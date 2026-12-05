<?php

namespace Tests\Feature;

use App\Enums\ActivityLogStatus;
use App\Enums\ApplicationStatus;
use App\Enums\ApprovalStatus;
use App\Enums\AttendanceStatus;
use App\Enums\LeaveType;
use App\Enums\PlacementStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceLocation;
use App\Models\Certificate;
use App\Models\Division;
use App\Models\Intern;
use App\Models\LeaveRequest;
use App\Models\Placement;
use App\Models\Subdivision;
use App\Models\SubdivisionQuota;
use App\Models\Supervisor;
use App\Models\User;
use App\Notifications\ApplicationGroupSummaryNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BulkActionsAndHrCertificateDownloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_supervisor_bulk_approval_creates_leave_attendance_and_skips_other_supervisor_data(): void
    {
        $supervisor = Supervisor::factory()->create();
        $ownPlacement = Placement::factory()->active()->create(['supervisor_id' => $supervisor->id]);
        $otherPlacement = Placement::factory()->active()->create();
        $start = now()->next('Monday')->toDateString();
        $own = LeaveRequest::factory()->pending()->create([
            'placement_id' => $ownPlacement->id, 'type' => LeaveType::SICK,
            'start_date' => $start, 'end_date' => $start,
        ]);
        $alreadyProcessed = LeaveRequest::factory()->approved()->create(['placement_id' => $ownPlacement->id]);
        $other = LeaveRequest::factory()->pending()->create(['placement_id' => $otherPlacement->id]);

        $response = $this->actingAs($supervisor->user)->post(route('sv.bulk.leaves'), [
            'decision' => 'approve', 'ids' => [$own->id, $alreadyProcessed->id, $other->id],
        ])->assertRedirect()->assertSessionHas('status', '1 berhasil, 2 dilewati.');

        $this->assertSame(ApprovalStatus::APPROVED, $own->fresh()->status);
        $this->assertSame(ApprovalStatus::PENDING, $other->fresh()->status);
        $this->assertTrue(Attendance::query()
            ->where('placement_id', $ownPlacement->id)
            ->whereDate('date', $start)
            ->where('status', AttendanceStatus::SICK)
            ->exists());
        $this->assertDatabaseHas('audit_logs', ['action' => 'leave_approved', 'record_id' => $own->id, 'user_id' => $supervisor->user_id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'bulk_leaves_approve', 'user_id' => $supervisor->user_id]);
        $this->assertCount(2, $response->getSession()->get('bulk_skipped'));
    }

    public function test_supervisor_bulk_activity_logs_and_corrections_apply_business_rules_and_audit(): void
    {
        $supervisor = Supervisor::factory()->create();
        $placement = Placement::factory()->active()->create(['supervisor_id' => $supervisor->id]);

        $logSubmitted = ActivityLog::factory()->submitted()->create(['placement_id' => $placement->id]);
        $logApproved = ActivityLog::factory()->approved()->create(['placement_id' => $placement->id]);

        $this->actingAs($supervisor->user)->post(route('sv.bulk.activity-logs'), [
            'decision' => 'reject', 'ids' => [$logSubmitted->id],
        ])->assertSessionHasErrors('reason');

        $this->post(route('sv.bulk.activity-logs'), [
            'decision' => 'reject', 'ids' => [$logSubmitted->id, $logApproved->id], 'reason' => 'Kurang rinci',
        ])->assertRedirect()->assertSessionHas('status', '1 berhasil, 1 dilewati.');

        $logSubmitted->refresh();
        $this->assertSame(ActivityLogStatus::REJECTED, $logSubmitted->status);
        $this->assertSame('Kurang rinci', $logSubmitted->supervisor_note);
        $this->assertSame($supervisor->user_id, $logSubmitted->validated_by);
        $this->assertNotNull($logSubmitted->validated_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'activity_log_rejected', 'record_id' => $logSubmitted->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'bulk_activity-logs_reject', 'user_id' => $supervisor->user_id]);

        $date = now()->toDateString();
        $attendance = Attendance::factory()->late()->create(['placement_id' => $placement->id, 'date' => $date]);
        $correction = AttendanceCorrection::factory()->pending()->create([
            'attendance_id' => $attendance->id,
            'proposed_check_in_at' => "{$date} 07:45:00",
            'proposed_check_out_at' => "{$date} 16:05:00",
        ]);
        $doneCorrection = AttendanceCorrection::factory()->approved()->create(['attendance_id' => $attendance->id]);

        $this->post(route('sv.bulk.corrections'), [
            'decision' => 'approve', 'ids' => [$correction->id, $doneCorrection->id],
        ])->assertRedirect()->assertSessionHas('status', '1 berhasil, 1 dilewati.');

        $correction->refresh();
        $attendance->refresh();
        $this->assertSame(ApprovalStatus::APPROVED, $correction->status);
        $this->assertSame(AttendanceStatus::PRESENT, $attendance->status);
        $this->assertSame('07:45', $attendance->check_in_at->format('H:i'));
        $this->assertSame('16:05', $attendance->check_out_at->format('H:i'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'correction_approved', 'record_id' => $correction->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'bulk_corrections_approve', 'user_id' => $supervisor->user_id]);
    }

    public function test_bulk_rejection_requires_reason_and_outside_radius_approval_recalculates_status(): void
    {
        $supervisor = Supervisor::factory()->create();
        $placement = Placement::factory()->active()->create(['supervisor_id' => $supervisor->id]);
        $attendance = Attendance::factory()->outsideRadius()->create([
            'placement_id' => $placement->id,
            'check_in_at' => now()->setTime(8, 20),
        ]);

        $this->actingAs($supervisor->user)->post(route('sv.bulk.outside-radius'), [
            'decision' => 'reject', 'ids' => [$attendance->id],
        ])->assertSessionHasErrors('reason');

        $this->post(route('sv.bulk.outside-radius'), [
            'decision' => 'approve', 'ids' => [$attendance->id],
        ])->assertRedirect();

        $this->assertSame(ApprovalStatus::APPROVED, $attendance->fresh()->approval_status);
        $this->assertSame(AttendanceStatus::LATE, $attendance->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'attendance_approved', 'record_id' => $attendance->id]);
    }

    public function test_select_all_filter_respects_search_and_caps_at_200_records(): void
    {
        $supervisor = Supervisor::factory()->create();
        $rayhanUser = User::factory()->intern()->create(['name' => 'Rayhan Pratama']);
        $rayhanIntern = Intern::factory()->create(['user_id' => $rayhanUser->id]);
        $rayhanPlacement = Placement::factory()->active()->create(['supervisor_id' => $supervisor->id, 'intern_id' => $rayhanIntern->id]);

        $otherUser = User::factory()->intern()->create(['name' => 'Siti Aisyah']);
        $otherIntern = Intern::factory()->create(['user_id' => $otherUser->id]);
        $otherPlacement = Placement::factory()->active()->create(['supervisor_id' => $supervisor->id, 'intern_id' => $otherIntern->id]);

        $otherLog = ActivityLog::factory()->submitted()->create(['placement_id' => $otherPlacement->id, 'description' => 'Tugas biasa']);
        $rows = [];
        for ($i = 0; $i < 205; $i++) {
            $rows[] = [
                'placement_id' => $rayhanPlacement->id,
                'date' => now()->toDateString(),
                'start_time' => '08:00:00',
                'end_time' => '12:00:00',
                'description' => "Aktivitas harian #{$i}",
                'status' => ActivityLogStatus::SUBMITTED->value,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        ActivityLog::query()->insert($rows);

        $this->actingAs($supervisor->user)
            ->getJson(route('sv.activity-logs.data', [
                'draw' => 1, 'start' => 0, 'length' => 10,
                'search' => ['value' => 'Rayhan', 'regex' => 'false'],
                'columns' => [
                    ['data' => 'select_checkbox', 'name' => 'select_checkbox', 'searchable' => 'false', 'orderable' => 'false'],
                    ['data' => 'intern_name', 'name' => 'intern_name', 'searchable' => 'true', 'orderable' => 'true'],
                    ['data' => 'description', 'name' => 'description', 'searchable' => 'true', 'orderable' => 'true'],
                ],
            ]))
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 205);

        $response = $this->post(route('sv.bulk.activity-logs'), [
            'decision' => 'approve',
            'select_all' => 1,
            'filter' => ['search' => 'Rayhan'],
        ])->assertRedirect();

        $this->assertStringContainsString('200 berhasil, 5 dilewati.', (string) $response->getSession()->get('status'));
        $this->assertSame(200, ActivityLog::query()->where('placement_id', $rayhanPlacement->id)->where('status', ActivityLogStatus::APPROVED)->count());
        $this->assertSame(5, ActivityLog::query()->where('placement_id', $rayhanPlacement->id)->where('status', ActivityLogStatus::SUBMITTED)->count());
        $this->assertSame(ActivityLogStatus::SUBMITTED, $otherLog->fresh()->status);
    }

    public function test_bulk_application_reject_and_accept_enforce_rules_quota_and_notifications(): void
    {
        Notification::fake();
        $admin = User::factory()->hrAdmin()->create();
        $division = Division::factory()->create();
        $subdivision = Subdivision::factory()->create(['division_id' => $division->id]);
        $supervisor = Supervisor::factory()->create(['subdivision_id' => $subdivision->id]);
        $location = AttendanceLocation::factory()->create(['subdivision_id' => $subdivision->id]);
        SubdivisionQuota::factory()->create([
            'subdivision_id' => $subdivision->id,
            'period_start' => now()->startOfYear()->toDateString(),
            'period_end' => now()->endOfYear()->toDateString(), 'quota' => 1,
        ]);

        $rejectTarget = Application::factory()->submitted()->create(['preferred_subdivision_id' => $subdivision->id]);
        $this->actingAs($admin)->post(route('hr.applications.bulk'), [
            'decision' => 'approve', 'ids' => [$rejectTarget->id],
        ])->assertSessionHasErrors('decision');
        $this->post(route('hr.applications.bulk'), [
            'decision' => 'reject', 'ids' => [$rejectTarget->id],
        ])->assertSessionHasErrors('reason');
        $this->post(route('hr.applications.bulk'), [
            'decision' => 'reject', 'ids' => [$rejectTarget->id], 'reason' => 'Berkas tidak lengkap',
        ])->assertRedirect()->assertSessionHas('status', '1 berhasil, 0 dilewati.');
        $this->assertSame(ApplicationStatus::REJECTED, $rejectTarget->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'application_rejected', 'record_id' => $rejectTarget->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'bulk_applications_reject', 'user_id' => $admin->id]);

        $first = Application::factory()->submitted()->create(['preferred_subdivision_id' => $subdivision->id]);
        $second = Application::factory()->submitted()->create(['preferred_subdivision_id' => $subdivision->id]);

        $response = $this->actingAs($admin)->post(route('hr.applications.bulk-accept'), [
            'select_all' => 1, 'filter' => ['status' => 'submitted', 'search' => ''],
            'supervisor_id' => $supervisor->id, 'attendance_location_id' => $location->id,
            'use_requested_period' => 1,
        ])->assertRedirect()->assertSessionHas('status', '1 berhasil, 1 dilewati.');

        $first->refresh();
        $second->refresh();
        $this->assertSame(ApplicationStatus::ACCEPTED, $first->status);
        $this->assertSame(ApplicationStatus::SUBMITTED, $second->status);
        $this->assertNotNull($first->intern_id);
        $this->assertSame(UserRole::INTERN, $first->intern->user->role);
        $this->assertSame(PlacementStatus::ACTIVE, $first->placement->status);
        $this->assertSame(1, Placement::query()->where('subdivision_id', $subdivision->id)->count());
        $this->assertSame('Kuota penuh.', $response->getSession()->get('bulk_skipped')[0]['reason']);
        Notification::assertSentOnDemand(ApplicationGroupSummaryNotification::class);
        $this->assertDatabaseHas('audit_logs', ['action' => 'application_accepted', 'record_id' => $first->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'bulk_applications_accept', 'user_id' => $admin->id]);
    }

    public function test_wrong_roles_receive_forbidden_on_bulk_endpoints(): void
    {
        $intern = User::factory()->intern()->create();
        $hr = User::factory()->hrAdmin()->create();
        $supervisor = Supervisor::factory()->create();

        $this->actingAs($intern)->post(route('sv.bulk.leaves'), ['decision' => 'approve', 'ids' => [1]])->assertForbidden();
        $this->actingAs($hr)->post(route('sv.bulk.activity-logs'), ['decision' => 'approve', 'ids' => [1]])->assertForbidden();
        $this->actingAs($supervisor->user)->post(route('hr.applications.bulk'), ['decision' => 'reject', 'ids' => [1], 'reason' => 'x'])->assertForbidden();
        $this->actingAs($supervisor->user)->post(route('hr.applications.bulk-accept'), ['ids' => [1]])->assertForbidden();
    }

    public function test_hr_certificate_requests_shows_download_only_for_issued_and_enforces_access_and_audit(): void
    {
        Storage::fake('local');
        $issued = Certificate::factory()->issued()->create(['printed_name' => 'Nama Peserta', 'number' => 'SERT/DINKES/2026/0001']);
        $requested = Certificate::factory()->requested()->create();
        $approvedPendingFile = Certificate::factory()->approved()->create(['file_path' => null]);
        $rejected = Certificate::factory()->rejected()->create();
        $revoked = Certificate::factory()->revoked()->create(['revocation_reason' => 'Kesalahan nama']);

        Storage::disk('local')->put($issued->file_path, '%PDF test');
        $admin = User::factory()->hrAdmin()->create();

        $page = $this->actingAs($admin)->get(route('hr.certificate-requests'))->assertOk();
        $page->assertSee(route('hr.certificates.download', $issued), false);
        $page->assertDontSee(route('hr.certificates.download', $requested), false);
        $page->assertDontSee(route('hr.certificates.download', $approvedPendingFile), false);
        $page->assertDontSee(route('hr.certificates.download', $rejected), false);
        $page->assertDontSee(route('hr.certificates.download', $revoked), false);
        $page->assertSee('Sedang diproses');
        $page->assertSee('Dicabut');
        $page->assertSee('Kesalahan nama');

        $this->actingAs($admin)->get(route('hr.certificates.download', $issued))
            ->assertOk()->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename=Sertifikat-SERT-DINKES-2026-0001-nama-peserta.pdf');
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id, 'action' => 'certificate_downloaded', 'table_name' => 'certificates', 'record_id' => $issued->id,
        ]);

        $this->actingAs(User::factory()->supervisor()->create())->get(route('hr.certificates.download', $issued))->assertForbidden();
        $this->actingAs(User::factory()->intern()->create())->get(route('hr.certificates.download', $issued))->assertForbidden();
        $this->actingAs(User::factory()->executive()->create())->get(route('hr.certificates.download', $issued))->assertForbidden();
        Storage::disk('local')->delete($issued->file_path);
        $this->actingAs($admin)->get(route('hr.certificates.download', $issued))->assertNotFound();
    }
}
