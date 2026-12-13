<?php

namespace Tests\Feature;

use App\Enums\InstitutionType;
use App\Enums\UserRole;
use App\Models\Division;
use App\Models\AttendanceLocation;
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

    /** Keep hidden division options in row actions out of the subdivision search index. */
    public function test_subdivision_search_excludes_the_edit_form_column(): void
    {
        $this->actingAs(User::factory()->hrAdmin()->create());

        $this->get(route('hr.master.subdivisions.index'))->assertOk()->assertSee('data-dt-columns="'.e(json_encode([
            ['title' => 'Data'],
            ['title' => 'Informasi'],
            ['title' => 'Status'],
            ['title' => 'Aksi', 'searchable' => false],
        ])).'"', false);
    }

    public function test_division_subdivision_and_quota_crud_allow_one_quota_per_subdivision(): void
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

        $quota = ['subdivision_id' => $subdivision->id, 'quota' => 4];
        $this->post(route('hr.master.quotas.store'), $quota)->assertRedirect();
        $this->from(route('hr.master.quotas.index'))
            ->post(route('hr.master.quotas.store'), $quota)
            ->assertSessionHasErrors('subdivision_id');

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
            'quota' => 2,
        ]);
        Placement::factory()->active()->create([
            'subdivision_id' => $subdivision->id,
            'start_date' => now()->addMonth()->toDateString(), 'end_date' => now()->addMonths(2)->toDateString(),
        ]);

        $this->actingAs(User::factory()->hrAdmin()->create())
            ->put(route('hr.master.quotas.update', ['record' => $quota->id]), [
                'subdivision_id' => $subdivision->id,
                'quota' => 0,
            ])->assertSessionHasErrors('quota');

        $this->assertSame(2, $quota->fresh()->quota);

        $this->put(route('hr.master.quotas.update', ['record' => $quota->id]), [
            'subdivision_id' => $subdivision->id, 'quota' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(1, $quota->fresh()->quota);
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

    public function test_attendance_location_coordinates_and_radius_are_validated_on_create_and_update(): void
    {
        $admin = User::factory()->hrAdmin()->create();
        $this->actingAs($admin);
        $payload = [
            'name' => 'Lokasi Batas Indonesia', 'address' => 'Surabaya', 'latitude' => -11,
            'longitude' => 141, 'radius_m' => 20, 'is_active' => 1,
        ];

        $this->post(route('hr.master.locations.store'), $payload)->assertRedirect();
        $location = AttendanceLocation::query()->where('name', $payload['name'])->firstOrFail();
        $this->assertSame('-11.0000000', $location->latitude);
        $this->assertSame('141.0000000', $location->longitude);
        $this->assertSame(20, $location->radius_m);

        $this->from(route('hr.master.locations.index'))->post(route('hr.master.locations.store'), $payload)
            ->assertSessionHasErrors('name');
        $this->from(route('hr.master.locations.index'))->post(route('hr.master.locations.store'), [
            ...$payload, 'name' => 'Koordinat Di Luar Indonesia', 'latitude' => -11.01, 'longitude' => 141.01, 'radius_m' => 19,
        ])->assertSessionHasErrors(['latitude', 'longitude', 'radius_m']);
        $this->from(route('hr.master.locations.index'))->post(route('hr.master.locations.store'), [
            ...$payload, 'name' => 'Radius Terlalu Besar', 'radius_m' => 1001,
        ])->assertSessionHasErrors('radius_m');

        $this->put(route('hr.master.locations.update', $location->id), [
            ...$payload, 'name' => 'Lokasi Diperbarui', 'latitude' => 6, 'longitude' => 95, 'radius_m' => 1000,
        ])->assertRedirect();
        $this->assertDatabaseHas('attendance_locations', ['id' => $location->id, 'name' => 'Lokasi Diperbarui', 'radius_m' => 1000]);
    }

    public function test_location_form_renders_osm_map_and_list_links_to_map(): void
    {
        $admin = User::factory()->hrAdmin()->create();
        $location = AttendanceLocation::factory()->create(['name' => 'Lokasi Peta Uji', 'latitude' => -7.25, 'longitude' => 112.75]);

        $this->actingAs($admin)->get(route('hr.master.locations.index'))
            ->assertOk()
            ->assertSee('https://tile.openstreetmap.org/{z}/{x}/{y}.png', false)
            ->assertSee('OpenStreetMap contributors')
            ->assertSee('Cari alamat')
            ->assertSee('Gunakan lokasi saya')
            ->assertSee('Lihat di peta')
            ->assertSee('mlat=-7.2500000&amp;mlon=112.7500000', false);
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
