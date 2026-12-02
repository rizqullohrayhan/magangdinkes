<?php

namespace Tests\Feature;

use App\Enums\ActivityLogStatus;
use App\Enums\ApprovalStatus;
use App\Enums\AttendanceStatus;
use App\Enums\FinalReportStatus;
use App\Enums\LeaveType;
use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Evaluation;
use App\Models\FinalReport;
use App\Models\GradeComponent;
use App\Models\Intern;
use App\Models\LeaveRequest;
use App\Models\Placement;
use App\Models\Project;
use App\Models\Setting;
use App\Models\Supervisor;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SupervisorPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_supervisor_module_pages_render_for_active_placements(): void
    {
        [$supervisor, $placement] = $this->supervisedPlacement();
        $this->actingAs($supervisor->user);
        foreach ([
            'sv.dashboard' => [], 'sv.interns' => [], 'sv.approvals.outside-radius' => [], 'sv.approvals.corrections' => [],
            'sv.approvals.leaves' => [], 'sv.activity-logs' => [], 'sv.final-reports' => [], 'sv.projects' => [],
            'sv.board' => [], 'sv.evaluations' => [], 'sv.evaluations.edit' => [$placement],
        ] as $route => $parameters) {
            $this->get(route($route, $parameters))->assertOk();
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_supervisor_cannot_view_or_process_another_supervisors_records(): void
    {
        [$owner, $placement] = $this->supervisedPlacement();
        [$otherSupervisor, $otherPlacement] = $this->supervisedPlacement();
        $attendance = Attendance::factory()->outsideRadius()->create(['placement_id' => $otherPlacement->id]);
        $this->actingAs($owner->user)->get(route('sv.interns'))->assertOk()->assertDontSee($otherPlacement->intern->user->name);
        $this->actingAs($owner->user)->post(route('sv.approvals.attendance', $attendance), ['decision' => 'approve'])->assertForbidden();
        $this->actingAs($owner->user)->get(route('sv.approvals.attendance-photo', [$attendance, 'in']))->assertForbidden();
    }

    public function test_intern_list_flags_attendance_below_configured_threshold(): void
    {
        [$supervisor, $placement] = $this->supervisedPlacement();
        Setting::query()->create(['name' => 'min_attendance_percent', 'value' => '80']);
        Attendance::factory()->present()->create(['placement_id' => $placement->id, 'date' => '2026-11-26']);
        Attendance::factory()->absent()->create(['placement_id' => $placement->id, 'date' => '2026-11-27']);
        $this->actingAs($supervisor->user)->get(route('sv.interns'))->assertOk()->assertSee('Di bawah ambang 80%');
    }

    public function test_outside_radius_approval_recalculates_attendance_status_from_server_time(): void
    {
        Carbon::setTestNow('2026-11-26 08:16:00');
        [$supervisor, $placement] = $this->supervisedPlacement();
        $attendance = Attendance::factory()->outsideRadius()->create([
            'placement_id' => $placement->id,
            'date' => '2026-11-26',
            'check_in_at' => '2026-11-26 08:16:00',
        ]);
        $this->actingAs($supervisor->user)->post(route('sv.approvals.attendance', $attendance), ['decision' => 'approve'])->assertRedirect();
        $this->assertSame(ApprovalStatus::APPROVED, $attendance->fresh()->approval_status);
        $this->assertSame(AttendanceStatus::LATE, $attendance->fresh()->status);
        $this->assertSame($supervisor->user->id, $attendance->fresh()->approved_by);
        $this->assertNotNull($attendance->fresh()->approved_at);
    }

    public function test_rejected_outside_radius_attendance_becomes_absent_and_requires_reason(): void
    {
        [$supervisor, $placement] = $this->supervisedPlacement();
        $attendance = Attendance::factory()->outsideRadius()->create(['placement_id' => $placement->id]);
        $this->from(route('sv.approvals.outside-radius'))->actingAs($supervisor->user)
            ->post(route('sv.approvals.attendance', $attendance), ['decision' => 'reject'])->assertSessionHasErrors('note');
        $this->actingAs($supervisor->user)->post(route('sv.approvals.attendance', $attendance), ['decision' => 'reject', 'note' => 'Lokasi tidak sesuai tugas lapangan.'])->assertRedirect();
        $this->assertSame(AttendanceStatus::ABSENT, $attendance->fresh()->status);
        $this->assertSame(ApprovalStatus::REJECTED, $attendance->fresh()->approval_status);
    }

    public function test_approved_leave_creates_attendance_rows_only_on_working_days(): void
    {
        Carbon::setTestNow('2026-11-26 10:00:00');
        [$supervisor, $placement] = $this->supervisedPlacement();
        $existingAttendance = Attendance::factory()->present()->create(['placement_id' => $placement->id, 'date' => '2026-11-26']);
        $leave = LeaveRequest::factory()->sick()->create([
            'placement_id' => $placement->id,
            'type' => LeaveType::SICK,
            'start_date' => '2026-11-26',
            'end_date' => '2026-11-29',
            'status' => ApprovalStatus::PENDING,
        ]);
        $this->actingAs($supervisor->user)->post(route('sv.approvals.leave', $leave), ['decision' => 'approve'])->assertRedirect();
        $this->assertSame(1, Attendance::query()->where('placement_id', $placement->id)->whereDate('date', '2026-11-26')->where('status', AttendanceStatus::SICK)->where('approval_status', ApprovalStatus::APPROVED)->count());
        $this->assertSame($existingAttendance->id, Attendance::query()->where('placement_id', $placement->id)->whereDate('date', '2026-11-26')->value('id'));
        $this->assertSame(1, Attendance::query()->where('placement_id', $placement->id)->whereDate('date', '2026-11-27')->where('status', AttendanceStatus::SICK)->count());
        $this->assertSame(0, Attendance::query()->where('placement_id', $placement->id)->whereDate('date', '2026-11-28')->count());
        $this->assertSame($supervisor->user->id, $leave->fresh()->processed_by);
        $this->assertNotNull($leave->fresh()->processed_at);
    }

    public function test_correction_approval_applies_proposed_times_and_recomputes_status(): void
    {
        Carbon::setTestNow('2026-11-26 10:00:00');
        [$supervisor, $placement] = $this->supervisedPlacement();
        $attendance = Attendance::factory()->outsideRadius()->create(['placement_id' => $placement->id, 'date' => '2026-11-26', 'check_in_at' => '2026-11-26 08:30:00']);
        $correction = $attendance->corrections()->create([
            'reason' => 'Jam GPS tidak tersinkron.', 'proposed_check_in_at' => '2026-11-26 08:10:00', 'status' => ApprovalStatus::PENDING,
        ]);
        $this->actingAs($supervisor->user)->post(route('sv.approvals.correction', $correction), ['decision' => 'approve'])->assertRedirect();
        $this->assertSame('2026-11-26 08:10:00', $attendance->fresh()->check_in_at->toDateTimeString());
        $this->assertSame(AttendanceStatus::PRESENT, $attendance->fresh()->status);
        $this->assertSame(ApprovalStatus::APPROVED, $correction->fresh()->status);
        $this->assertSame($supervisor->user->id, $correction->fresh()->processed_by);
    }

    public function test_activity_log_rejection_requires_supervisor_note_and_is_scoped(): void
    {
        [$supervisor, $placement] = $this->supervisedPlacement();
        $log = ActivityLog::factory()->submitted()->create(['placement_id' => $placement->id]);
        $this->from(route('sv.activity-logs'))->actingAs($supervisor->user)->post(route('sv.activity-logs.decision', $log), ['decision' => 'reject'])->assertSessionHasErrors('note');
        $this->actingAs($supervisor->user)->post(route('sv.activity-logs.decision', $log), ['decision' => 'reject', 'note' => 'Mohon tambahkan keluaran kegiatan.'])->assertRedirect();
        $this->assertSame(ActivityLogStatus::REJECTED, $log->fresh()->status);
        $this->assertSame('Mohon tambahkan keluaran kegiatan.', $log->fresh()->supervisor_note);
        $this->assertSame($supervisor->user->id, $log->fresh()->validated_by);
    }

    public function test_project_and_task_assignment_are_limited_to_supervised_placements(): void
    {
        [$supervisor, $placement] = $this->supervisedPlacement();
        [$other, $otherPlacement] = $this->supervisedPlacement();
        $project = Project::factory()->create(['created_by' => $supervisor->user->id, 'subdivision_id' => $supervisor->subdivision_id]);
        $this->actingAs($supervisor->user)->post(route('sv.projects.members.store', $project), ['placement_id' => $placement->id])->assertRedirect();
        $this->from(route('sv.projects'))->actingAs($supervisor->user)->post(route('sv.projects.members.store', $project), ['placement_id' => $otherPlacement->id])->assertNotFound();
        $this->assertDatabaseHas('project_members', ['project_id' => $project->id, 'placement_id' => $placement->id]);
    }

    public function test_supervisor_project_page_renders_projects_with_members(): void
    {
        [$supervisor, $placement] = $this->supervisedPlacement();
        $project = Project::factory()->create([
            'created_by' => $supervisor->user->id,
            'subdivision_id' => $supervisor->subdivision_id,
        ]);
        $project->members()->attach($placement->id);
        $task = Task::factory()->create([
            'project_id' => $project->id,
            'assigned_to' => $placement->id,
        ]);

        $this->actingAs($supervisor->user)
            ->get(route('sv.projects'))
            ->assertOk()
            ->assertSee($project->name)
            ->assertSee($placement->intern->user->name)
            ->assertSee($task->title);
    }

    public function test_supervisor_can_manage_project_tasks_and_done_sets_completed_at(): void
    {
        [$supervisor, $placement] = $this->supervisedPlacement();
        $this->actingAs($supervisor->user)->post(route('sv.projects.store'), [
            'name' => 'Pemetaan Data', 'description' => 'Pemetaan layanan kesehatan', 'status' => 'ongoing',
        ])->assertRedirect();
        $project = Project::query()->where('created_by', $supervisor->user->id)->firstOrFail();
        $this->post(route('sv.projects.members.store', $project), ['placement_id' => $placement->id])->assertRedirect();
        $this->post(route('sv.projects.tasks.store', $project), [
            'title' => 'Buat rancangan', 'priority' => 'high', 'assigned_to' => $placement->id, 'status' => 'todo', 'progress' => 0,
        ])->assertRedirect();
        $task = Task::query()->where('project_id', $project->id)->firstOrFail();
        $this->put(route('sv.projects.tasks.update', [$project, $task]), [
            'title' => $task->title, 'priority' => 'high', 'assigned_to' => $placement->id, 'status' => 'done', 'progress' => 100,
        ])->assertRedirect();
        $this->assertSame(TaskStatus::DONE, $task->fresh()->status);
        $this->assertNotNull($task->fresh()->completed_at);
    }

    public function test_board_task_reopens_after_save_and_validation_error(): void
    {
        [$supervisor, $placement] = $this->supervisedPlacement();
        $project = Project::factory()->create([
            'created_by' => $supervisor->user->id,
            'subdivision_id' => $supervisor->subdivision_id,
        ]);
        $task = Task::factory()->todo()->create(['project_id' => $project->id, 'assigned_to' => $placement->id]);
        Task::factory()->done()->create(['project_id' => $project->id, 'assigned_to' => $placement->id]);

        $this->actingAs($supervisor->user)->get(route('sv.board'))
            ->assertSee('Selesai (1)')
            ->assertSee('data-bs-target="#task-column-done" aria-expanded="false"', false)
            ->assertSee('data-bs-target="#task-card-'.$task->id.'" aria-expanded="false"', false);

        $this->from(route('sv.board'))->actingAs($supervisor->user)
            ->put(route('sv.board.move', $task), ['status' => 'doing', 'progress' => 35])
            ->assertRedirect(route('sv.board'))
            ->assertSessionHas('open_task', $task->id);

        $this->get(route('sv.board'))
            ->assertSee('class="collapse show" id="task-card-'.$task->id.'"', false)
            ->assertSee('aria-expanded="true"', false);

        $this->from(route('sv.board'))->post(route('sv.board.comments.store', $task), ['body' => ''])
            ->assertSessionHasErrors('body')
            ->assertSessionHas('open_task', $task->id);
        $this->get(route('sv.board'))->assertSee('class="collapse show" id="task-card-'.$task->id.'"', false);
    }

    public function test_final_report_revision_requires_note_and_records_reviewer(): void
    {
        [$supervisor, $placement] = $this->supervisedPlacement();
        $report = FinalReport::factory()->submitted()->create(['placement_id' => $placement->id, 'version' => 1]);
        $this->from(route('sv.final-reports'))->actingAs($supervisor->user)
            ->post(route('sv.final-reports.decision', $report), ['decision' => 'revision'])->assertSessionHasErrors('revision_note');
        $this->actingAs($supervisor->user)->post(route('sv.final-reports.decision', $report), [
            'decision' => 'revision', 'revision_note' => 'Tambahkan ringkasan hasil kegiatan.',
        ])->assertRedirect();
        $this->assertSame(FinalReportStatus::REVISION, $report->fresh()->status);
        $this->assertSame('Tambahkan ringkasan hasil kegiatan.', $report->fresh()->revision_note);
        $this->assertSame($supervisor->user->id, $report->fresh()->reviewed_by);
    }

    public function test_evaluation_weight_snapshots_score_lock_prerequisites_and_locked_edits(): void
    {
        [$supervisor, $placement] = $this->supervisedPlacement();
        $first = GradeComponent::factory()->create(['weight' => 30, 'sort_order' => 1]);
        $second = GradeComponent::factory()->create(['weight' => 70, 'sort_order' => 2]);
        $this->actingAs($supervisor->user)->put(route('sv.evaluations.update', $placement), ['scores' => [$first->id => 80]])->assertRedirect();
        $this->from(route('sv.evaluations.edit', $placement))->post(route('sv.evaluations.lock', $placement))->assertSessionHasErrors('evaluation');
        $this->assertNull(Evaluation::query()->where('placement_id', $placement->id)->firstOrFail()->final_score);
        $this->actingAs($supervisor->user)->put(route('sv.evaluations.update', $placement), ['scores' => [$first->id => 80, $second->id => 90]])->assertRedirect();
        $evaluation = Evaluation::query()->where('placement_id', $placement->id)->firstOrFail();
        $this->assertSame('87.00', $evaluation->fresh()->final_score);
        $this->assertSame('30.00', $evaluation->details()->where('grade_component_id', $first->id)->firstOrFail()->weight_snapshot);
        $this->from(route('sv.evaluations.edit', $placement))->post(route('sv.evaluations.lock', $placement))->assertSessionHasErrors('evaluation');
        FinalReport::factory()->approved()->create(['placement_id' => $placement->id, 'version' => 1]);
        $this->actingAs($supervisor->user)->post(route('sv.evaluations.lock', $placement))->assertRedirect();
        $this->assertNotNull($evaluation->fresh()->locked_at);
        $this->actingAs($supervisor->user)->put(route('sv.evaluations.update', $placement), ['scores' => [$first->id => 20, $second->id => 40]])->assertForbidden();
        $this->expectException(ValidationException::class);
        $evaluation->fresh()->update(['final_score' => 1]);
    }

    public function test_hr_admin_unlocks_evaluation_with_audited_reason(): void
    {
        [$supervisor, $placement] = $this->supervisedPlacement();
        $evaluation = Evaluation::factory()->locked()->create(['placement_id' => $placement->id]);
        $hr = User::factory()->hrAdmin()->create();
        $this->actingAs($supervisor->user)->post(route('hr.evaluations.unlock', $evaluation), ['reason' => 'Perlu koreksi nilai komponen.'])->assertForbidden();
        $this->actingAs($hr);
        try {
            $evaluation->update(['locked_at' => null, 'locked_by' => null]);
            $this->fail('Pembukaan kunci harus melalui layanan yang mencatat alasan.');
        } catch (ValidationException) {
            $this->assertNotNull($evaluation->fresh()->locked_at);
        }
        $this->post(route('hr.evaluations.unlock', $evaluation), ['reason' => 'Perlu koreksi nilai komponen.'])->assertRedirect();
        $this->assertNull($evaluation->fresh()->locked_at);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $hr->id, 'table_name' => 'evaluations', 'action' => 'evaluation_unlocked']);
        $audit = AuditLog::query()->where('table_name', 'evaluations')->where('record_id', $evaluation->id)->where('action', 'evaluation_unlocked')->latest('id')->firstOrFail();
        $this->assertSame('Perlu koreksi nilai komponen.', $audit->new_values['reason']);
    }

    /** @return array{0: Supervisor, 1: Placement} */
    private function supervisedPlacement(): array
    {
        $supervisor = Supervisor::factory()->create();
        $intern = Intern::factory()->create();
        $placement = Placement::factory()->active()->create([
            'supervisor_id' => $supervisor->id,
            'subdivision_id' => $supervisor->subdivision_id,
            'intern_id' => $intern->id,
            'start_date' => now()->subDays(10)->toDateString(),
            'end_date' => now()->addMonths(2)->toDateString(),
        ]);

        return [$supervisor, $placement];
    }
}
