<?php

namespace Tests\Feature;

use App\Enums\CertificateStatus;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\Intern;
use App\Models\LeaveRequest;
use App\Models\Placement;
use App\Models\Supervisor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StageCDataTableTest extends TestCase
{
    use RefreshDatabase;

    public function test_participant_lists_only_return_rows_for_own_active_placement(): void
    {
        $user = User::factory()->intern()->create();
        $intern = Intern::factory()->create(['user_id' => $user->id]);
        $own = Placement::factory()->active()->create(['intern_id' => $intern->id]);
        $other = Placement::factory()->active()->create();
        $ownAttendance = Attendance::factory()->create(['placement_id' => $own->id]);
        $otherAttendance = Attendance::factory()->create(['placement_id' => $other->id]);
        LeaveRequest::factory()->create(['placement_id' => $own->id]);
        LeaveRequest::factory()->create(['placement_id' => $other->id]);
        ActivityLog::factory()->submitted()->create(['placement_id' => $own->id]);
        ActivityLog::factory()->submitted()->create(['placement_id' => $other->id]);
        AttendanceCorrection::factory()->create(['attendance_id' => $ownAttendance->id]);
        AttendanceCorrection::factory()->create(['attendance_id' => $otherAttendance->id]);

        $this->actingAs($user);
        foreach (['in.attendance.data', 'in.leaves.data', 'in.activity-logs.data', 'in.corrections.data'] as $route) {
            $this->getJson(route($route, ['draw' => 1, 'start' => 0, 'length' => 50]))
                ->assertOk()->assertJsonPath('recordsFiltered', 1);
        }
    }

    public function test_supervisor_approval_queues_only_include_their_active_placements(): void
    {
        $supervisor = Supervisor::factory()->create();
        $user = $supervisor->user;
        $own = Placement::factory()->active()->create(['supervisor_id' => $supervisor->id]);
        $other = Placement::factory()->active()->create();
        $ownAttendance = Attendance::factory()->outsideRadius()->create(['placement_id' => $own->id]);
        $otherAttendance = Attendance::factory()->outsideRadius()->create(['placement_id' => $other->id]);
        AttendanceCorrection::factory()->pending()->create(['attendance_id' => $ownAttendance->id]);
        AttendanceCorrection::factory()->pending()->create(['attendance_id' => $otherAttendance->id]);
        LeaveRequest::factory()->pending()->create(['placement_id' => $own->id]);
        LeaveRequest::factory()->pending()->create(['placement_id' => $other->id]);
        ActivityLog::factory()->submitted()->create(['placement_id' => $own->id]);
        ActivityLog::factory()->submitted()->create(['placement_id' => $other->id]);

        $this->actingAs($user);
        foreach (['sv.approvals.outside-radius.data', 'sv.approvals.corrections.data', 'sv.approvals.leaves.data', 'sv.activity-logs.data'] as $route) {
            $this->getJson(route($route, ['draw' => 1, 'start' => 0, 'length' => 50]))->assertOk()->assertJsonPath('recordsFiltered', 1);
        }
    }

    public function test_hr_report_audit_placement_and_executive_certificate_endpoints_render_json_and_filters(): void
    {
        $hr = User::factory()->hrAdmin()->create();
        $placement = Placement::factory()->active()->create();
        Attendance::factory()->present()->create(['placement_id' => $placement->id]);
        AuditLog::query()->create(['user_id' => $hr->id, 'action' => 'updated', 'table_name' => 'placements', 'record_id' => $placement->id, 'ip_address' => '127.0.0.1']);
        $this->actingAs($hr);
        $this->getJson(route('hr.placements.data', ['draw' => 1, 'start' => 0, 'length' => 10, 'status' => 'active']))->assertOk()->assertJsonPath('recordsFiltered', 1);
        $this->getJson(route('hr.attendance-report.data', ['draw' => 1, 'start' => 0, 'length' => 10, 'period_start' => now()->subDay()->toDateString(), 'period_end' => now()->addDay()->toDateString()]))->assertOk()->assertJsonPath('recordsFiltered', 1);
        $reportCsv = $this->get(route('hr.attendance-report.export', ['subdivision_id' => $placement->subdivision_id]))
            ->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString($placement->intern->user->name, $reportCsv->getContent());
        $this->getJson(route('hr.audit-logs.data', ['draw' => 1, 'start' => 0, 'length' => 10, 'user_id' => $hr->id]))->assertOk()->assertJsonPath('recordsFiltered', 1);
        $auditCsv = $this->get(route('hr.audit-logs.export', ['user_id' => $hr->id]))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('updated', $auditCsv->getContent());

        $certificate = Certificate::factory()->requested()->create();
        $certificateResponse = $this->actingAs(User::factory()->executive()->create())
            ->getJson(route('ex.certificates.data', ['draw' => 1, 'start' => 0, 'length' => 10, 'status' => CertificateStatus::REQUESTED->value]))
            ->assertOk()->assertJsonPath('recordsFiltered', 1);
        $certificateAction = $certificateResponse->json('data.0.actions');
        $this->assertStringContainsString('data-action="'.route('ex.certificates.decide', $certificate).'"', $certificateAction);
        $this->assertStringContainsString('data-method="POST"', $certificateAction);
    }

    public function test_server_lists_are_forbidden_to_other_roles(): void
    {
        $this->actingAs(User::factory()->intern()->create())
            ->getJson(route('hr.placements.data', ['draw' => 1, 'start' => 0, 'length' => 10]))->assertForbidden();
        $this->actingAs(User::factory()->hrAdmin()->create())
            ->getJson(route('in.attendance.data', ['draw' => 1, 'start' => 0, 'length' => 10]))->assertForbidden();
    }

    public function test_participant_attendance_endpoint_uses_a_fixed_number_of_queries(): void
    {
        $user = User::factory()->intern()->create();
        $intern = Intern::factory()->create(['user_id' => $user->id]);
        $placement = Placement::factory()->active()->create(['intern_id' => $intern->id]);
        Attendance::factory()->create(['placement_id' => $placement->id, 'date' => now()->subDay()->toDateString()]);
        $this->actingAs($user);

        $this->getJson(route('in.attendance.data', ['draw' => 1, 'start' => 0, 'length' => 50]))->assertOk();
        $oneRowQueries = $this->countAttendanceQueries();
        foreach (range(2, 10) as $daysAgo) {
            Attendance::factory()->create(['placement_id' => $placement->id, 'date' => now()->subDays($daysAgo)->toDateString()]);
        }
        $tenRowQueries = $this->countAttendanceQueries();

        $this->assertSame($oneRowQueries, $tenRowQueries);
    }

    private function countAttendanceQueries(): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('in.attendance.data', ['draw' => 1, 'start' => 0, 'length' => 50]))->assertOk();
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $queries;
    }

    public function test_converted_list_pages_render_for_each_role(): void
    {
        $hr = User::factory()->hrAdmin()->create();
        $this->actingAs($hr)->get(route('hr.placements'))->assertOk()->assertSee('placements-table');
        $this->get(route('hr.attendance-report'))->assertOk()->assertSee('attendance-report-table');
        $this->get(route('hr.audit-logs'))->assertOk()->assertSee('audit-logs-table');
        $this->actingAs(User::factory()->executive()->create())->get(route('ex.certificates'))->assertOk()->assertSee('executive-certificates-table');

        $supervisor = Supervisor::factory()->create();
        $this->actingAs($supervisor->user)->get(route('sv.approvals.outside-radius'))->assertOk()->assertSee('supervisor-outside-radius-table');
        $this->get(route('sv.approvals.corrections'))->assertOk()->assertSee('supervisor-corrections-table');
        $this->get(route('sv.approvals.leaves'))->assertOk()->assertSee('supervisor-leaves-table');
        $this->get(route('sv.activity-logs'))
            ->assertOk()
            ->assertSee('supervisor-activity-logs-table')
            ->assertSee('data-dt-ajax=', false)
            ->assertDontSee('data-ajax=', false)
            ->assertSee('data-dt-columns=', false)
            ->assertDontSee('data-columns=', false);

        $user = User::factory()->intern()->create();
        $intern = Intern::factory()->create(['user_id' => $user->id]);
        Placement::factory()->active()->create(['intern_id' => $intern->id]);
        $this->actingAs($user)->get(route('in.attendance'))->assertOk()->assertSee('intern-attendance-table');
        $this->get(route('in.leaves'))->assertOk()->assertSee('intern-leaves-table');
        $this->get(route('in.corrections'))->assertOk()->assertSee('intern-corrections-table');
        $this->get(route('in.activity-logs'))->assertOk()->assertSee('intern-activity-logs-table');
    }
}
