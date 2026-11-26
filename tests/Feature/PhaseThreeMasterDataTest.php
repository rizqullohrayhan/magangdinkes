<?php

namespace Tests\Feature;

use App\Enums\InstitutionType;
use App\Enums\UserRole;
use App\Models\Division;
use App\Models\GradeComponent;
use App\Models\Placement;
use App\Models\Subdivision;
use App\Models\SubdivisionQuota;
use App\Models\Supervisor;
use App\Models\User;
use App\Notifications\QueuedResetPasswordNotification;
use App\Policies\EvaluationPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PhaseThreeMasterDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_data_pages_are_role_protected_and_render_the_shared_template(): void
    {
        $admin = User::factory()->hrAdmin()->create();
        $pages = [
            'divisions', 'subdivisions', 'quotas', 'institutions',
            'supervisors', 'locations', 'grade-components',
        ];

        foreach ($pages as $page) {
            $this->actingAs($admin)->get(route("hr.master.{$page}.index"))
                ->assertOk()
                ->assertSee('Tambah');
        }

        $this->actingAs(User::factory()->intern()->create())
            ->get(route('hr.master.divisions.index'))->assertForbidden();
    }

    public function test_division_subdivision_and_quota_crud_reject_overlapping_periods(): void
    {
        $this->actingAs(User::factory()->hrAdmin()->create());
        $this->post(route('hr.master.divisions.store'), [
            'code' => 'DIV-X', 'name' => 'Bidang Uji', 'alias' => 'Uji', 'is_active' => 1,
        ])->assertRedirect();
        $division = Division::query()->where('code', 'DIV-X')->firstOrFail();

        $this->post(route('hr.master.subdivisions.store'), [
            'division_id' => $division->id, 'code' => 'SUB-X', 'name' => 'Sub-bidang Uji', 'alias' => '', 'is_active' => 1,
        ])->assertRedirect();
        $subdivision = Subdivision::query()->where('code', 'SUB-X')->firstOrFail();

        $period = ['period_start' => '2026-01-01', 'period_end' => '2026-06-30', 'subdivision_id' => $subdivision->id, 'quota' => 4];
        $this->post(route('hr.master.quotas.store'), $period)->assertRedirect();
        $this->from(route('hr.master.quotas.index'))
            ->post(route('hr.master.quotas.store'), [...$period, 'period_start' => '2026-06-01', 'period_end' => '2026-12-31'])
            ->assertSessionHasErrors('period_start');

        $this->assertSame(1, SubdivisionQuota::query()->where('subdivision_id', $subdivision->id)->count());
        $this->assertDatabaseHas('audit_logs', ['table_name' => 'divisions', 'action' => 'created']);
        $this->assertDatabaseHas('audit_logs', ['table_name' => 'subdivision_quotas', 'action' => 'created']);
    }

    public function test_quota_cannot_be_lowered_below_active_placements(): void
    {
        $division = Division::factory()->create();
        $subdivision = Subdivision::factory()->create(['division_id' => $division->id]);
        $quota = SubdivisionQuota::factory()->create([
            'subdivision_id' => $subdivision->id,
            'period_start' => '2026-01-01', 'period_end' => '2026-12-31', 'quota' => 2,
        ]);
        Placement::factory()->active()->create([
            'subdivision_id' => $subdivision->id,
            'start_date' => '2026-06-01', 'end_date' => '2026-08-31',
        ]);

        $this->actingAs(User::factory()->hrAdmin()->create())
            ->put(route('hr.master.quotas.update', ['record' => $quota->id]), [
                'subdivision_id' => $subdivision->id,
                'period_start' => '2026-01-01', 'period_end' => '2026-12-31', 'quota' => 0,
            ])->assertSessionHasErrors('quota');

        $this->assertSame(2, $quota->fresh()->quota);
    }

    public function test_institutions_locations_and_supervisors_are_created_with_audits_and_queued_setup(): void
    {
        Notification::fake();
        $division = Division::factory()->create();
        $subdivision = Subdivision::factory()->create(['division_id' => $division->id]);
        $admin = User::factory()->hrAdmin()->create();
        $this->actingAs($admin);

        $this->post(route('hr.master.institutions.store'), [
            'name' => 'Institut Kesehatan Uji', 'type' => InstitutionType::UNIVERSITY->value,
            'address' => 'Surabaya', 'contact' => '0311234567',
        ])->assertRedirect();
        $this->post(route('hr.master.locations.store'), [
            'subdivision_id' => $subdivision->id, 'name' => 'Lokasi Uji', 'address' => 'Surabaya',
            'latitude' => -7.25, 'longitude' => 112.75, 'radius_m' => 150, 'is_active' => 1,
        ])->assertRedirect();
        $this->post(route('hr.master.supervisors.store'), [
            'name' => 'Pembina Uji', 'email' => 'pembina-uji@example.test', 'subdivision_id' => $subdivision->id,
            'employee_number' => '198800001', 'position' => 'Pembina Lapangan', 'phone' => '081234567890',
        ])->assertRedirect();

        $this->assertDatabaseHas('institutions', ['name' => 'Institut Kesehatan Uji', 'type' => InstitutionType::UNIVERSITY->value]);
        $this->assertDatabaseHas('attendance_locations', ['name' => 'Lokasi Uji', 'radius_m' => 150]);
        $user = User::query()->where('email', 'pembina-uji@example.test')->firstOrFail();
        $this->assertSame(UserRole::SUPERVISOR, $user->role);
        $this->assertInstanceOf(Supervisor::class, $user->supervisor);
        Notification::assertSentTo($user, QueuedResetPasswordNotification::class);
        $this->assertDatabaseHas('audit_logs', ['table_name' => 'attendance_locations', 'action' => 'created']);
    }

    public function test_active_grade_component_weights_are_limited_and_evaluation_requires_one_hundred_percent(): void
    {
        $admin = User::factory()->hrAdmin()->create();
        $this->actingAs($admin);
        foreach ([60, 40] as $index => $weight) {
            $this->post(route('hr.master.grade-components.store'), [
                'name' => 'Komponen '.$index, 'weight' => $weight, 'sort_order' => $index, 'is_active' => 1,
            ])->assertRedirect();
        }

        $supervisor = Supervisor::factory()->create();
        $policy = app(EvaluationPolicy::class);
        $this->assertTrue($policy->create($supervisor->user));

        $this->from(route('hr.master.grade-components.index'))
            ->post(route('hr.master.grade-components.store'), [
                'name' => 'Komponen tambahan', 'weight' => 1, 'sort_order' => 3, 'is_active' => 1,
            ])->assertSessionHasErrors('weight');

        GradeComponent::query()->firstOrFail()->update(['is_active' => false]);
        $this->assertFalse($policy->create($supervisor->user));
    }

    public function test_master_pages_and_records_are_unavailable_to_other_roles(): void
    {
        $intern = User::factory()->intern()->create();
        $division = Division::factory()->create();

        $this->actingAs($intern)->post(route('hr.master.divisions.store'), [
            'name' => 'Tidak boleh dibuat', 'is_active' => 1,
        ])->assertForbidden();
        $this->actingAs($intern)->get(route('hr.master.divisions.index'))->assertForbidden();
        $this->assertDatabaseMissing('divisions', ['name' => 'Tidak boleh dibuat']);
    }
}
