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
                ->assertSee('Aksi')
                ->assertDontSee('colspan=', false);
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
                ->assertSee('Kuota vs Terisi')
                ->assertDontSee('colspan="4"', false);
        }
    }

    public function test_dashboard_quota_rows_match_the_four_headers_when_divisions_exist(): void
    {
        Division::factory()->create();

        foreach ([UserRole::HR_ADMIN, UserRole::EXECUTIVE] as $role) {
            $response = $this->actingAs(User::factory()->create(['role' => $role]))
                ->get(route($role === UserRole::HR_ADMIN ? 'hr.dashboard' : 'ex.dashboard'))
                ->assertOk();
            $document = new \DOMDocument;
            $this->assertTrue($document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING));
            $xpath = new \DOMXPath($document);
            $row = $xpath->query('//*[@id="dashboard-quotas"]/tbody/tr')->item(0);

            $this->assertNotNull($row);
            $this->assertSame(4, $xpath->query('./td', $row)->length);
        }
    }
}
