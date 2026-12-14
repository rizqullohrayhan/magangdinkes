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
        $certificate = Certificate::factory()->draft()->create(['placement_id' => $placement->id]);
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
        foreach ([$attendance, $correction, $leave, $log, $task, $evaluation, $report, $certificate] as $record) {
            $this->assertModelExists($record);
        }

        $this->post(route('hr.certificates.create', $placement))->assertSessionHasErrors('certificate');
        $this->post(route('hr.certificates.regenerate', $certificate))->assertSessionHasErrors('certificate');
        $this->getJson(route('hr.certificates.data'))->assertOk()->assertJsonCount(0, 'data');
        $this->withSession(['captcha_answer' => 9])->post(route('status.submit'), [
            'tracking_code' => $placement->application->tracking_code,
            'captcha' => '9',
        ])->assertOk()->assertSee('Anggota 1 — Penempatan dibatalkan')->assertDontSee($participant->email);

        $this->actingAs($participant)->get(route('in.attendance'))->assertOk()->assertSee('Ajukan magang lagi');
        $this->get(route('in.placements.history'))->assertOk()->assertSee('Mengundurkan diri.');
        $this->get(route('in.placements.history.show', $placement))->assertOk()->assertSee($attendance->status->label());
        $this->actingAs(User::factory()->intern()->create())
            ->get(route('in.placements.history.show', $placement))->assertForbidden();
    }
}
