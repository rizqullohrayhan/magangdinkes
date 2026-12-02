<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ApplicationDataTableTest extends TestCase
{
    use RefreshDatabase;

    public function test_endpoint_returns_datatables_json_and_filters_by_status(): void
    {
        $this->actingAs(User::factory()->hrAdmin()->create());
        $this->get(route('hr.applications'))->assertOk()->assertSee('applications-table');
        Application::factory()->submitted()->create(['full_name' => 'Dina Submitted']);
        Application::factory()->accepted()->create(['full_name' => 'Dina Accepted']);

        $response = $this->getJson(route('hr.applications.data', ['status' => 'submitted', ...$this->tableParams()]));

        $response->assertOk()
            ->assertJsonPath('draw', 1)
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.full_name', 'Dina Submitted')
            ->assertJsonPath('data.0.status_badge', fn (string $badge): bool => str_contains($badge, 'Diajukan'));
    }

    public function test_search_and_sort_are_applied_by_datatables_query(): void
    {
        $this->actingAs(User::factory()->hrAdmin()->create());
        Application::factory()->submitted()->create(['full_name' => 'Zahra Putri']);
        Application::factory()->submitted()->create(['full_name' => 'Zahra Ananda']);
        Application::factory()->submitted()->create(['full_name' => 'Nama Lain']);

        $search = $this->tableParams(search: 'Zahra');
        $this->getJson(route('hr.applications.data', $search))
            ->assertOk()->assertJsonPath('recordsFiltered', 2);

        $sort = $this->tableParams(orderDirection: 'asc');
        $this->getJson(route('hr.applications.data', $sort))
            ->assertOk()
            ->assertJsonPath('data.0.full_name', 'Nama Lain');
    }

    public function test_other_roles_receive_forbidden_for_application_table_endpoint(): void
    {
        $this->actingAs(User::factory()->intern()->create())
            ->getJson(route('hr.applications.data', $this->tableParams()))
            ->assertForbidden();
    }

    public function test_eager_loaded_list_query_count_does_not_grow_with_result_count(): void
    {
        $this->actingAs(User::factory()->hrAdmin()->create());
        Application::factory()->submitted()->create();

        $singleCount = $this->countQueriesForTable();
        Application::factory()->count(19)->submitted()->create();
        $manyCount = $this->countQueriesForTable();

        $this->assertSame($singleCount, $manyCount, "Expected fixed eager-load query count; got {$singleCount} and {$manyCount}.");
    }

    private function countQueriesForTable(): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('hr.applications.data', $this->tableParams()))->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    /** @return array<string, mixed> */
    private function tableParams(string $search = '', string $orderDirection = 'desc'): array
    {
        $columns = [
            ['data' => 'full_name', 'name' => 'full_name', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
            ['data' => 'email', 'name' => 'email', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
            ['data' => 'student_number', 'name' => 'student_number', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
            ['data' => 'institution_name', 'name' => 'institution_name', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
            ['data' => 'tracking_code', 'name' => 'tracking_code', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '', 'regex' => 'false']],
        ];

        return [
            'draw' => 1,
            'start' => 0,
            'length' => 50,
            'search' => ['value' => $search, 'regex' => 'false'],
            'columns' => $columns,
            'order' => [['column' => 0, 'dir' => $orderDirection, 'name' => 'full_name']],
        ];
    }
}
