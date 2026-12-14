<?php

namespace Tests\Feature;

use App\Enums\FinalReportStatus;
use App\Enums\PlacementStatus;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Certificate;
use App\Models\Evaluation;
use App\Models\FinalReport;
use App\Models\LeaveRequest;
use App\Models\Placement;
use App\Models\Task;
use App\Models\User;
use App\Notifications\PlacementLifecycleNotification;
use App\Services\SupervisorPortalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Covers cancellation metadata, queue membership, certificate guards and participant history. */
class PlacementCancellationTest extends TestCase
{
    use RefreshDatabase;

    /** Use an actual workday and a positive control to exercise the scheduler filters. */
    public function test_absent_command_excludes_cancellations_and_effective_cutoffs(): void
    {
        $day = today()->startOfWeek();
        $active = Placement::factory()->active()->create();
        $cancelled = Placement::factory()->cancelled()->create();
        $cutoff = Placement::factory()->active()->create(['cancellation_effective_date' => $day->copy()->subDay()]);
        $this->artisan('attendance:mark-absent', ['--date' => $day->toDateString()])->assertSuccessful();
        $this->assertSame(1, $active->attendances()->count());
        $this->assertSame(0, $cancelled->attendances()->count());
        $this->assertSame(0, $cutoff->attendances()->count());
    }

    /** Verify opt-in delivery without sending any real messages or private reasons. */
    public function test_configurable_placement_channels(): void
    {
        \Illuminate\Support\Facades\Http::fake(['https://gateway.test/*' => \Illuminate\Support\Facades\Http::response([], 200)]);
        $placement = Placement::factory()->create(['cancellation_reason' => 'Informasi privat']);
        $placement->intern->update(['phone' => '081234567890']);
        $participant = $placement->intern->user;
        $notice = new PlacementLifecycleNotification($placement, true);
        $channel = \App\Notifications\Channels\PlacementWhatsAppChannel::class;
        config(['notifications.placement_cancelled' => ['mail', $channel], 'notifications.whatsapp.url' => 'https://gateway.test/send', 'notifications.whatsapp.token' => 'test']);
        $this->assertSame(['mail', $channel], $notice->via($participant));
        app($channel)->send($participant, $notice);
        \Illuminate\Support\Facades\Http::assertSent(fn ($request) => $request['to'] === '081234567890'
            && str_contains($request['message'], 'dibatalkan') && ! str_contains($request['message'], 'Informasi privat'));
    }

    /** Require revocation before cancellation, even when accessed through the POST endpoint. */
    public function test_issued_certificate_prevents_cancellation(): void
    {
        Notification::fake();
        $placement = Placement::factory()->active()->create();
        $certificate = Certificate::factory()->issued()->create(['placement_id' => $placement->id]);
        $this->actingAs(User::factory()->hrAdmin()->create())->post(route('hr.placements.cancel', $placement), [
            'cancellation_reason' => 'Mengundurkan diri', 'cancellation_effective_date' => today()->toDateString(),
        ])->assertSessionHasErrors('cancellation_reason');
        $this->assertSame(PlacementStatus::ACTIVE, $placement->refresh()->status);
        $this->assertNotSoftDeleted($certificate);
    }

    /** Preserve pending records but withdraw them from review and block certificate generation. */
    public function test_cancellation_hides_pending_work_and_disallows_certificates(): void
    {
        Notification::fake();
        $placement = Placement::factory()->active()->create();
        $member = $placement->application->members()->sole();
        $placement->update(['application_member_id' => $member->id]);
        $attendance = Attendance::factory()->outsideRadius()->create(['placement_id' => $placement->id]);
        $correction = AttendanceCorrection::factory()->pending()->create(['attendance_id' => $attendance->id]);
        $leave = LeaveRequest::factory()->pending()->create(['placement_id' => $placement->id]);
        $log = ActivityLog::factory()->submitted()->create(['placement_id' => $placement->id]);
        $task = Task::factory()->create(['assigned_to' => $placement->id]);
        $evaluation = Evaluation::factory()->create(['placement_id' => $placement->id, 'locked_at' => null]);
        $report = FinalReport::factory()->create(['placement_id' => $placement->id, 'status' => FinalReportStatus::SUBMITTED]);
        \Illuminate\Support\Facades\Storage::fake('local')->put('certificates/test.pdf', '%PDF');
        $certificate = Certificate::factory()->draft()->create(['placement_id' => $placement->id, 'draft_path' => 'certificates/test.pdf']);
        $preserved = collect([$attendance, $correction, $leave, $log, $task, $evaluation, $report])->map(fn ($record) => $record->fresh()->getRawOriginal());
        $supervisor = $placement->supervisor->user;
        $participant = $placement->intern->user;
        $portal = app(SupervisorPortalService::class);
        $this->assertSame(1, $portal->pendingAttendances($supervisor)->total());
        $this->assertCount(1, $portal->taskBoard($supervisor));

        $this->actingAs(User::factory()->hrAdmin()->create());
        $url = route('hr.placements.cancel', $placement);
        $this->post($url)->assertSessionHasErrors(['cancellation_reason', 'cancellation_effective_date']);
        $this->post($url, ['cancellation_reason' => 'Mengundurkan diri.', 'cancellation_effective_date' => today()->toDateString()])
            ->assertSessionHasNoErrors();

        $this->assertSame(PlacementStatus::CANCELLED, $placement->refresh()->status);
        $this->assertSame('Mengundurkan diri.', $placement->cancellation_reason);
        $this->assertTrue($placement->cancellation_effective_date->isToday());
        Notification::assertSentTo($participant, PlacementLifecycleNotification::class);
        Notification::assertSentTo($supervisor, PlacementLifecycleNotification::class);

        $this->assertSame(0, $portal->pendingAttendances($supervisor)->total());
        $this->assertSame(0, $portal->pendingCorrections($supervisor)->total());
        $this->assertSame(0, $portal->pendingLeaves($supervisor)->total());
        $this->assertSame(0, $portal->pendingActivityLogs($supervisor)->total());
        $this->assertCount(0, $portal->taskBoard($supervisor));
        $this->assertCount(0, $portal->finalReports($supervisor));
        $this->assertCount(0, $portal->internPlacements($supervisor));
        foreach ([$attendance, $correction, $leave, $log, $task, $evaluation, $report] as $record) {
            $this->assertModelExists($record);
        }

        $this->post(route('hr.certificates.create', $placement))->assertSessionHasErrors('certificate');
        $this->assertSoftDeleted($certificate);
        \Illuminate\Support\Facades\Storage::disk('local')->assertMissing('certificates/test.pdf');
        $this->assertSame(auth()->id(), $placement->cancelled_by);
        $this->assertNotNull($placement->cancelled_at);
        $this->post(route('hr.certificates.regenerate', $certificate))->assertNotFound();
        $this->getJson(route('hr.certificates.data'))->assertOk()->assertJsonCount(0, 'data');
        $this->withSession(['captcha_answer' => 9])->post(route('status.submit'), [
            'tracking_code' => $placement->application->tracking_code,
            'captcha' => '9',
        ])->assertOk()->assertSee('Anggota 1 — Penempatan dibatalkan')->assertDontSee($participant->email);

        $this->getJson(route('hr.attendance-report.data', [
            'draw' => 1, 'start' => 0, 'length' => 10, 'period_start' => $placement->start_date->toDateString(), 'period_end' => $placement->end_date->toDateString(),
        ]))->assertOk()->assertJsonPath('recordsFiltered', 0);
        $this->actingAs($supervisor)->post(route('sv.activity-logs.decision', $log), ['decision' => 'approve'])->assertForbidden();
        $this->post(route('sv.final-reports.decision', $report), ['decision' => 'approve'])->assertForbidden();
        $this->post(route('sv.approvals.leave', $leave), ['decision' => 'approve'])->assertForbidden();
        $this->post(route('sv.approvals.correction', $correction), ['decision' => 'approve'])->assertForbidden();
        $this->assertFalse($supervisor->can('process', $leave));
        $this->assertFalse($supervisor->can('approve', $attendance));
        $this->assertFalse($participant->can('update', $task));
        $this->assertFalse($supervisor->can('update', $evaluation));
        $this->artisan('attendance:mark-absent', ['--date' => $placement->start_date->toDateString()])->assertSuccessful();
        $this->assertSame(1, $placement->attendances()->count());
        foreach ([$attendance, $correction, $leave, $log, $task, $evaluation, $report] as $index => $record) {
            $this->assertEquals($preserved[$index], $record->fresh()->getRawOriginal());
        }
        $this->actingAs($participant)->get(route('in.attendance'))->assertOk()->assertSee('Ajukan magang lagi');
        $this->get(route('in.placements.history'))->assertOk()->assertSee('Mengundurkan diri.');
        $this->get(route('in.placements.history.show', $placement))->assertOk()->assertSee($attendance->status->label());
        $this->actingAs(User::factory()->intern()->create())
            ->get(route('in.placements.history.show', $placement))->assertForbidden();
    }
}
