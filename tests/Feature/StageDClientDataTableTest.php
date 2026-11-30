<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Division;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StageDClientDataTableTest extends TestCase
{
    use RefreshDatabase;

    public function test_small_master_data_lists_render_as_client_side_datatables_with_actions(): void
    {
        $admin = User::factory()->create(['role' => UserRole::HR_ADMIN]);

        foreach (['divisions', 'subdivisions', 'quotas', 'locations', 'grade-components', 'institutions', 'supervisors'] as $resource) {
            $this->actingAs($admin)
                ->get(route("hr.master.{$resource}.index"))
                ->assertOk()
                ->assertSee("id=\"master-data-{$resource}\"", false)
                ->assertSee('data-mode="client"', false)
                ->assertSee('Aksi');
        }

        Division::factory()->create();
        $this->get(route('hr.master.divisions.index'))
            ->assertOk()
            ->assertSee('Ubah')
            ->assertSee('Hapus');
    }

    public function test_hr_and_executive_dashboards_render_the_client_side_quota_summary(): void
    {
        foreach ([UserRole::HR_ADMIN, UserRole::EXECUTIVE] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route($role === UserRole::HR_ADMIN ? 'hr.dashboard' : 'ex.dashboard'))
                ->assertOk()
                ->assertSee('id="dashboard-quotas"', false)
                ->assertSee('data-mode="client"', false)
                ->assertSee('Kuota vs Terisi');
        }
    }
}
