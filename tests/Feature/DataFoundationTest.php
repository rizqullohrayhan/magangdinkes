<?php

namespace Tests\Feature;

use App\Enums\ActivityLogStatus;
use App\Enums\ApplicationStatus;
use App\Enums\ApprovalStatus;
use App\Enums\AttendanceStatus;
use App\Enums\CertificateStatus;
use App\Enums\EducationLevel;
use App\Enums\FinalReportStatus;
use App\Enums\InstitutionType;
use App\Enums\LeaveType;
use App\Enums\PlacementStatus;
use App\Enums\Priority;
use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceLocation;
use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\CertificateSequence;
use App\Models\Division;
use App\Models\Evaluation;
use App\Models\EvaluationDetail;
use App\Models\FinalReport;
use App\Models\GradeComponent;
use App\Models\Institution;
use App\Models\Intern;
use App\Models\LeaveRequest;
use App\Models\Placement;
use App\Models\Project;
use App\Models\Setting;
use App\Models\Subdivision;
use App\Models\SubdivisionQuota;
use App\Models\Supervisor;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DataFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_application_auto_fills_preferred_division_from_subdivision_and_records_history(): void
    {
        $divisionA = Division::factory()->create();
        $subdivisionA = Subdivision::factory()->create(['division_id' => $divisionA->id]);

        $divisionB = Division::factory()->create();
        $subdivisionB = Subdivision::factory()->create(['division_id' => $divisionB->id]);

        $application = Application::factory()->create([
            'preferred_subdivision_id' => $subdivisionA->id,
            'preferred_division_id' => null,
        ]);

        $this->assertSame($divisionA->id, $application->preferred_division_id);
        $this->assertSame($divisionA->id, $application->preferredDivision->id);
        $this->assertSame($subdivisionA->id, $application->preferredSubdivision->id);
        $this->assertNotEmpty($application->tracking_code);
        $this->assertCount(1, $application->histories);
        $this->assertSame(ApplicationStatus::SUBMITTED, $application->histories->first()->status);

        $application->update(['preferred_subdivision_id' => $subdivisionB->id]);
        $this->assertSame($divisionB->id, $application->fresh()->preferred_division_id);
    }

    public function test_core_relationships_and_enum_casts_work_bidirectionally(): void
    {
        $hrUser = User::factory()->hrAdmin()->create();
        $execUser = User::factory()->executive()->create();
        $institution = Institution::factory()->university()->create();
        $division = Division::factory()->create();
        $subdivision = Subdivision::factory()->create(['division_id' => $division->id]);
        $quota = SubdivisionQuota::factory()->create(['subdivision_id' => $subdivision->id]);
        $location = AttendanceLocation::factory()->create(['subdivision_id' => $subdivision->id]);
        $supervisor = Supervisor::factory()->create(['subdivision_id' => $subdivision->id]);
        $intern = Intern::factory()->create(['institution_id' => $institution->id]);

        $application = Application::factory()->accepted()->create([
            'intern_id' => $intern->id,
            'institution_id' => $institution->id,
            'preferred_subdivision_id' => $subdivision->id,
            'verified_by' => $hrUser->id,
        ]);

        $placement = Placement::factory()->active()->create([
            'application_id' => $application->id,
            'intern_id' => $intern->id,
            'subdivision_id' => $subdivision->id,
            'supervisor_id' => $supervisor->id,
            'attendance_location_id' => $location->id,
        ]);

        $attendance = Attendance::factory()->outsideRadius()->create([
            'placement_id' => $placement->id,
            'date' => '2026-11-26',
        ]);

        $correction = AttendanceCorrection::factory()->pending()->create([
            'attendance_id' => $attendance->id,
        ]);

        $leave = LeaveRequest::factory()->sick()->pending()->create([
            'placement_id' => $placement->id,
        ]);

        $project = Project::factory()->ongoing()->create([
            'subdivision_id' => $subdivision->id,
            'created_by' => $supervisor->user_id,
        ]);
        $project->members()->attach($placement->id);

        $task = Task::factory()->highPriority()->doing()->create([
            'project_id' => $project->id,
            'assigned_to' => $placement->id,
        ]);
        $comment = TaskComment::factory()->create([
            'task_id' => $task->id,
            'user_id' => $intern->user_id,
        ]);

        $log = ActivityLog::factory()->approved()->create([
            'placement_id' => $placement->id,
            'task_id' => $task->id,
            'validated_by' => $supervisor->user_id,
        ]);

        $report = FinalReport::factory()->approved()->create([
            'placement_id' => $placement->id,
            'version' => 1,
            'reviewed_by' => $supervisor->user_id,
        ]);

        $component = GradeComponent::factory()->create(['weight' => 100.00]);
        $evaluation = Evaluation::factory()->locked()->create([
            'placement_id' => $placement->id,
            'evaluated_by' => $supervisor->user_id,
            'locked_by' => $supervisor->user_id,
            'final_score' => 91.50,
        ]);
        $detail = EvaluationDetail::factory()->create([
            'evaluation_id' => $evaluation->id,
            'grade_component_id' => $component->id,
            'score' => 91.50,
            'weight_snapshot' => 100.00,
        ]);

        $certificate = Certificate::factory()->issued()->create([
            'placement_id' => $placement->id,
            'requested_by' => $hrUser->id,
            'approved_by' => $execUser->id,
        ]);

        $sequence = CertificateSequence::query()->create([
            'year' => 2026,
            'last_number' => 1,
        ]);

        $audit = AuditLog::query()->create([
            'user_id' => $hrUser->id,
            'action' => 'created',
            'table_name' => 'placements',
            'record_id' => $placement->id,
            'new_values' => ['status' => 'active'],
        ]);

        // Traversal & bidirectional assertions
        $this->assertSame($placement->id, $application->placement->id);
        $this->assertSame($attendance->id, $application->placement->attendances->first()->id);
        $this->assertSame($evaluation->id, $application->placement->evaluation->id);
        $this->assertSame($certificate->id, $application->placement->certificate->id);

        $this->assertSame($division->id, $subdivision->division->id);
        $this->assertCount(1, $division->subdivisions);
        $this->assertCount(1, $subdivision->quotas);
        $this->assertSame($quota->id, $subdivision->quotas->first()->id);
        $this->assertCount(1, $project->members);
        $this->assertCount(1, $placement->projects);
        $this->assertSame($comment->id, $task->comments->first()->id);
        $this->assertSame($log->id, $task->activityLogs->first()->id);
        $this->assertSame($correction->id, $attendance->corrections->first()->id);
        $this->assertSame($leave->id, $placement->leaveRequests->first()->id);
        $this->assertSame($report->id, $placement->finalReports->first()->id);
        $this->assertSame($detail->id, $evaluation->details->first()->id);
        $this->assertSame($detail->id, $component->evaluationDetails->first()->id);
        $this->assertSame(2026, $sequence->getKey());
        $this->assertFalse($sequence->timestamps);
        $this->assertNull(AuditLog::UPDATED_AT);
        $this->assertSame($hrUser->id, $audit->user->id);

        // Enum cast assertions
        $this->assertSame(UserRole::HR_ADMIN, $hrUser->role);
        $this->assertSame(InstitutionType::UNIVERSITY, $institution->type);
        $this->assertSame(EducationLevel::BACHELOR, $intern->education_level);
        $this->assertSame(ApplicationStatus::ACCEPTED, $application->status);
        $this->assertSame(PlacementStatus::ACTIVE, $placement->status);
        $this->assertSame(AttendanceStatus::OUTSIDERADIUS, $attendance->status);
        $this->assertSame(ApprovalStatus::PENDING, $attendance->approval_status);
        $this->assertSame(ApprovalStatus::PENDING, $correction->status);
        $this->assertSame(LeaveType::SICK, $leave->type);
        $this->assertSame(ApprovalStatus::PENDING, $leave->status);
        $this->assertSame(ProjectStatus::ONGOING, $project->status);
        $this->assertSame(Priority::HIGH, $task->priority);
        $this->assertSame(TaskStatus::DOING, $task->status);
        $this->assertSame(ActivityLogStatus::APPROVED, $log->status);
        $this->assertSame(FinalReportStatus::APPROVED, $report->status);
        $this->assertSame(CertificateStatus::ISSUED, $certificate->status);

        // Scopes
        $this->assertCount(1, Placement::active()->get());
        $this->assertCount(1, Attendance::forDate('2026-11-26')->get());
        $this->assertCount(1, Attendance::outsideRadius()->pendingApproval()->get());
        $this->assertCount(1, Certificate::issued()->get());
        $this->assertCount(1, SubdivisionQuota::forDate(now())->get());
    }

    public function test_unique_constraints_prevent_duplicate_attendance_date_and_report_version(): void
    {
        $placement = Placement::factory()->create();

        Attendance::factory()->create([
            'placement_id' => $placement->id,
            'date' => '2026-11-26',
        ]);

        try {
            Attendance::factory()->create([
                'placement_id' => $placement->id,
                'date' => '2026-11-26',
            ]);
            $this->fail('Expected unique constraint violation on attendances(placement_id, date).');
        } catch (QueryException $e) {
            $this->assertStringContainsString('attendances', $e->getMessage());
        }

        FinalReport::factory()->create([
            'placement_id' => $placement->id,
            'version' => 1,
        ]);

        try {
            FinalReport::factory()->create([
                'placement_id' => $placement->id,
                'version' => 1,
            ]);
            $this->fail('Expected unique constraint violation on final_reports(placement_id, version).');
        } catch (QueryException $e) {
            $this->assertStringContainsString('final_reports', $e->getMessage());
        }
    }

    public function test_master_and_demo_seeders_run_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoSeeder::class);

        // Run a second time to assert idempotency
        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoSeeder::class);

        $this->assertSame('80', Setting::getValue('min_attendance_percent'));
        $this->assertSame('08:00', Setting::getValue('check_in_time'));
        $this->assertSame('15', Setting::getValue('late_tolerance_minutes'));
        $this->assertSame('365', Setting::getValue('photo_retention_days'));
        $this->assertSame('1,2,3,4,5', Setting::getValue('working_days'));

        $this->assertSame(5, GradeComponent::active()->count());
        $this->assertEquals(100.00, (float) GradeComponent::active()->sum('weight'));

        $this->assertSame(7, Division::count());
        $this->assertSame(17, Subdivision::count());
        $this->assertSame(34, SubdivisionQuota::count());
        $this->assertSame(1, AttendanceLocation::where('name', 'Kantor Dinkes Jatim')->where('radius_m', 100)->count());
        $this->assertSame(7, Institution::count());

        $this->assertSame(3, Supervisor::count());
        $this->assertSame(8, Intern::count());
        $this->assertTrue(Application::submitted()->exists());
        $this->assertTrue(Application::accepted()->exists());
        $this->assertTrue(Application::rejected()->exists());
        $this->assertSame(6, Placement::active()->count());
        $this->assertSame(2, Placement::completed()->count());
        $this->assertTrue(Attendance::exists());
        $this->assertTrue(LeaveRequest::exists());
        $this->assertTrue(ActivityLog::exists());
        $this->assertTrue(Task::exists());
        $this->assertTrue(FinalReport::exists());
        $this->assertTrue(Evaluation::locked()->exists());
        $this->assertTrue(Certificate::issued()->exists());

        $demoHr = User::where('email', 'sdmk@dinkes.test')->first();
        $this->assertNotNull($demoHr);
        $this->assertTrue(Hash::check('password', $demoHr->password));
    }
}
