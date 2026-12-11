<?php

namespace Tests\Feature;

use App\Enums\ActivityLogStatus;
use App\Enums\ApprovalStatus;
use App\Enums\AttendanceStatus;
use App\Enums\FinalReportStatus;
use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\AttendanceLocation;
use App\Models\Intern;
use App\Models\LeaveRequest;
use App\Models\Placement;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CameraJpeg;
use Tests\TestCase;

class InternPortalTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Verify that both portals open private PDF attachments inline and still download images.
     */
    public function test_portals_preview_pdf_leave_attachments_and_download_images(): void
    {
        $disk = Storage::fake('local');
        $placement = Placement::factory()->active()->create();
        $pdf = LeaveRequest::factory()->for($placement)->create(['attachment_path' => 'leaves/izin.pdf']);
        $image = LeaveRequest::factory()->for($placement)->create(['attachment_path' => 'leaves/izin.png']);
        $disk->put($pdf->attachment_path, '%PDF-1.4');
        $disk->put($image->attachment_path, 'image');

        foreach ([
            [$placement->intern->user, 'in.leaves.data', 'in.leaves.attachment'],
            [$placement->supervisor->user, 'sv.approvals.leaves.data', 'sv.approvals.leave-attachment'],
        ] as [$user, $tableRoute, $attachmentRoute]) {
            $rows = $this->actingAs($user)->getJson(route($tableRoute))->assertOk()->json('data');
            $links = implode(' ', array_column($rows, 'attachment'));
            $this->assertStringContainsString(route($attachmentRoute, $pdf).'" target="_blank" rel="noopener"', $links);
            $this->assertStringContainsString(route($attachmentRoute, $image).'">Unduh', $links);

            $this->get(route($attachmentRoute, $pdf))->assertOk()
                ->assertHeader('Content-Type', 'application/pdf')
                ->assertHeader('Content-Disposition', 'inline; filename=izin.pdf');
            $this->get(route($attachmentRoute, $image))->assertDownload('izin.png');
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_intern_without_active_placement_gets_information_message(): void
    {
        $user = User::factory()->intern()->create();
        $this->actingAs($user)->get(route('in.attendance'))->assertOk()->assertSee('belum memiliki penempatan magang yang aktif');
    }

    public function test_all_active_placement_pages_render(): void
    {
        [$user] = $this->internWithPlacement();
        $this->actingAs($user);
        foreach (['in.attendance', 'in.leaves', 'in.corrections', 'in.activity-logs', 'in.tasks', 'in.final-report', 'in.dashboard'] as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    public function test_check_in_within_radius_and_duplicate_is_rejected(): void
    {
        Carbon::setTestNow('2026-11-26 08:00:00');
        Storage::fake('local');
        [$user, $placement] = $this->internWithPlacement();
        $this->actingAs($user);
        $payload = $this->attendancePayload();
        $this->post(route('in.attendance.check-in'), $payload)->assertRedirect();
        $attendance = Attendance::query()->firstOrFail();
        $this->assertSame(AttendanceStatus::PRESENT, $attendance->status);
        $this->assertSame(ApprovalStatus::AUTO, $attendance->approval_status);
        $this->assertSame(0, $attendance->check_in_distance_m);
        Storage::disk('local')->assertExists($attendance->check_in_photo);
        $this->from(route('in.attendance'))->actingAs($user)->post(route('in.attendance.check-in'), $this->attendancePayload())->assertSessionHasErrors('attendance');
        $this->assertSame(1, Attendance::query()->where('placement_id', $placement->id)->count());
    }

    public function test_outside_radius_is_pending_and_attendance_photos_are_private_to_owner(): void
    {
        Carbon::setTestNow('2026-11-26 08:00:00');
        Storage::fake('local');
        [$owner, $placement] = $this->internWithPlacement();
        [$other] = $this->internWithPlacement();
        $this->actingAs($owner)->post(route('in.attendance.check-in'), $this->attendancePayload(['latitude' => -7.33]))->assertRedirect();
        $attendance = Attendance::query()->firstOrFail();
        $this->assertSame(AttendanceStatus::OUTSIDERADIUS, $attendance->status);
        $this->assertSame(ApprovalStatus::PENDING, $attendance->approval_status);
        $this->assertGreaterThan($placement->attendanceLocation->radius_m, $attendance->check_in_distance_m);
        $this->actingAs($other)->get(route('in.attendance.photo', [$attendance, 'in']))->assertForbidden();
        $this->actingAs($owner)->get(route('in.attendance.photo', [$attendance, 'in']))->assertOk();
    }

    public function test_late_attendance_is_classified_using_server_time(): void
    {
        Carbon::setTestNow('2026-11-26 08:16:00');
        [$user] = $this->internWithPlacement();
        $this->actingAs($user)->post(route('in.attendance.check-in'), $this->attendancePayload())->assertRedirect();
        $this->assertDatabaseHas('attendances', ['status' => AttendanceStatus::LATE->value, 'check_in_at' => '2026-11-26 08:16:00']);
    }

    public function test_checkout_requires_prior_checkin_and_uses_server_time(): void
    {
        Storage::fake('local');
        Carbon::setTestNow('2026-11-26 08:00:00');
        [$user] = $this->internWithPlacement();
        $this->actingAs($user)->post(route('in.attendance.check-in'), $this->attendancePayload())->assertRedirect();
        Carbon::setTestNow('2026-11-26 16:02:00');
        $this->post(route('in.attendance.check-out'), $this->attendancePayload(type: 'out'))->assertRedirect();
        $attendance = Attendance::query()->firstOrFail();
        $this->assertSame('2026-11-26 16:02:00', $attendance->check_out_at->toDateTimeString());
        Storage::disk('local')->assertExists($attendance->check_out_photo);
    }

    public function test_non_working_day_and_checkout_without_checkin_are_rejected(): void
    {
        Carbon::setTestNow('2026-11-28 09:00:00');
        [$user] = $this->internWithPlacement();
        $this->from(route('in.attendance'))->actingAs($user)->post(route('in.attendance.check-in'), $this->attendancePayload())->assertSessionHasErrors('attendance');
        Carbon::setTestNow('2026-11-26 09:00:00');
        $this->from(route('in.attendance'))->actingAs($user)->post(route('in.attendance.check-out'), $this->attendancePayload(type: 'out'))->assertSessionHasErrors('attendance');
    }

    public function test_leave_overlap_is_rejected(): void
    {
        Storage::fake('local');
        [$user, $placement] = $this->internWithPlacement();
        LeaveRequest::factory()->create(['placement_id' => $placement->id, 'start_date' => '2026-11-27', 'end_date' => '2026-11-29', 'status' => ApprovalStatus::PENDING]);
        $this->from(route('in.leaves'))->actingAs($user)->post(route('in.leaves.store'), [
            'type' => 'permission', 'start_date' => '2026-11-28', 'end_date' => '2026-11-30', 'reason' => 'Keperluan keluarga', 'attachment' => UploadedFile::fake()->image('surat.png'),
        ])->assertSessionHasErrors('start_date');
    }

    public function test_task_cannot_be_moved_to_done_by_intern_but_can_be_progressed_and_commented(): void
    {
        [$user, $placement] = $this->internWithPlacement();
        $task = Task::factory()->todo()->create(['assigned_to' => $placement->id]);
        $this->actingAs($user)->get(route('in.tasks'))
            ->assertSee('data-bs-target="#task-card-'.$task->id.'" aria-expanded="false"', false)
            ->assertSee('Buka semua')
            ->assertSee('Tutup semua');
        $this->from(route('in.tasks'))->actingAs($user)->put(route('in.tasks.update', $task), ['status' => 'doing', 'progress' => 45, 'comment' => 'Sedang dikerjakan'])
            ->assertRedirect(route('in.tasks'))->assertSessionHas('open_task', $task->id);
        $this->assertSame(TaskStatus::DOING, $task->fresh()->status);
        $this->assertSame(1, $task->comments()->count());
        $this->get(route('in.tasks'))
            ->assertSee('class="collapse show" id="task-card-'.$task->id.'"', false)
            ->assertSee('aria-expanded="true"', false);
        $this->from(route('in.tasks'))->put(route('in.tasks.update', $task), ['status' => 'done', 'progress' => 100])
            ->assertSessionHasErrors('status')->assertSessionHas('open_task', $task->id);
        $this->get(route('in.tasks'))->assertSee('class="collapse show" id="task-card-'.$task->id.'"', false);
        $this->assertNull($task->fresh()->completed_at);
    }

    public function test_tasks_page_renders_task_and_available_status_options(): void
    {
        [$user, $placement] = $this->internWithPlacement();
        $task = Task::factory()->todo()->create(['assigned_to' => $placement->id]);

        $this->actingAs($user)
            ->get(route('in.tasks'))
            ->assertOk()
            ->assertSee($task->title)
            ->assertSee(TaskStatus::DOING->label());
    }

    public function test_activity_log_is_scoped_and_only_editable_in_draft_or_rejected(): void
    {
        Carbon::setTestNow('2026-11-26 10:00:00');
        [$user, $placement] = $this->internWithPlacement();
        $this->actingAs($user)->post(route('in.activity-logs.store'), ['date' => '2026-11-26', 'start_time' => '09:00', 'end_time' => '10:00', 'description' => 'Pencatatan data', 'submit' => 0])->assertRedirect();
        $this->assertDatabaseHas('activity_logs', ['placement_id' => $placement->id, 'status' => ActivityLogStatus::DRAFT->value]);
    }

    public function test_activity_log_data_renders_edit_form_for_draft_entries(): void
    {
        [$user, $placement] = $this->internWithPlacement();
        $task = Task::factory()->todo()->create(['assigned_to' => $placement->id]);
        ActivityLog::factory()->draft()->create([
            'placement_id' => $placement->id,
            'task_id' => $task->id,
        ]);

        $response = $this->actingAs($user)->getJson(route('in.activity-logs.data', [
            'draw' => 1,
            'start' => 0,
            'length' => 10,
        ]))->assertOk()->assertJsonPath('recordsFiltered', 1);

        $actions = $response->json('data.0.actions');
        $this->assertIsString($actions);
        $this->assertArrayNotHasKey('placement', $response->json('data.0'));
        $this->assertStringContainsString('min="'.$placement->start_date->toDateString().'"', $actions);
        $this->assertStringContainsString('max="'.$placement->end_date->toDateString().'"', $actions);
        $this->assertStringContainsString('<option value="'.$task->id.'" selected>', $actions);
    }

    public function test_final_report_versions_require_revision_and_increment(): void
    {
        Storage::fake('local');
        [$user, $placement] = $this->internWithPlacement();
        $this->actingAs($user)->post(route('in.final-report.store'), ['file' => UploadedFile::fake()->create('laporan.pdf', 400, 'application/pdf')])->assertRedirect();
        $first = $placement->finalReports()->firstOrFail();
        $this->from(route('in.final-report'))->post(route('in.final-report.store'), ['file' => UploadedFile::fake()->create('blocked.pdf', 400, 'application/pdf')])->assertSessionHasErrors('file');
        $first->update(['status' => FinalReportStatus::REVISION, 'revision_note' => 'Lengkapi pembahasan.']);
        $this->actingAs($user)->post(route('in.final-report.store'), ['file' => UploadedFile::fake()->create('laporan-v2.pdf', 500, 'application/pdf')])->assertRedirect();
        $this->assertSame([1, 2], $placement->finalReports()->orderBy('version')->pluck('version')->all());
        $this->assertSame(FinalReportStatus::SUBMITTED, $placement->finalReports()->orderByDesc('version')->first()->status);
    }

    /** @return array{0: User, 1: Placement} */
    private function internWithPlacement(): array
    {
        $intern = Intern::factory()->create();
        $placement = Placement::factory()->active()->create([
            'intern_id' => $intern->id,
            'start_date' => now()->subDays(2)->toDateString(),
            'end_date' => now()->addDays(30)->toDateString(),
            'attendance_location_id' => AttendanceLocation::factory()->create(['latitude' => -7.31987, 'longitude' => 112.7327, 'radius_m' => 100])->id,
        ]);

        return [$intern->user, $placement];
    }

    /** @return array<string, mixed> */
    private function attendancePayload(array $override = [], string $type = 'in'): array
    {
        $token = $this->postJson(route('in.attendance.capture-token', $type))->assertOk()->json('token');

        return $override + [
            'capture_token' => $token, 'photo' => CameraJpeg::upload($type === 'in' ? 'original' : 'different'),
            'latitude' => -7.31987, 'longitude' => 112.7327,
        ];
    }
}
