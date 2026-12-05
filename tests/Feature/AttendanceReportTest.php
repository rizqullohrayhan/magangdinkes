<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Placement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AttendanceReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_hr_attendance_report_renders_a_paginated_summary(): void
    {
        Carbon::setTestNow('2026-11-26 10:00:00');
        $placement = Placement::factory()->active()->create([
            'start_date' => '2026-11-01',
            'end_date' => '2026-12-31',
        ]);
        Attendance::factory()->present()->create([
            'placement_id' => $placement->id,
            'date' => '2026-11-26',
        ]);

        $response = $this->actingAs(User::factory()->hrAdmin()->create())
            ->get(route('hr.attendance-report', [
                'start' => '2026-11-01',
                'end' => '2026-11-26',
            ]));

        $response->assertOk()->assertSee(route('hr.attendance-report.data'), false);
        $this->getJson(route('hr.attendance-report.data', [
            'period_start' => '2026-11-01', 'period_end' => '2026-11-26', 'length' => 1,
        ]))->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.intern', $placement->intern->user->name)
            ->assertJsonPath('data.0.present', 1);
    }

    public function test_hr_attendance_report_exports_a_summary_as_csv(): void
    {
        Carbon::setTestNow('2026-11-26 10:00:00');
        $placement = Placement::factory()->active()->create([
            'start_date' => '2026-11-01',
            'end_date' => '2026-12-31',
        ]);
        Attendance::factory()->present()->create([
            'placement_id' => $placement->id,
            'date' => '2026-11-26',
        ]);

        $response = $this->actingAs(User::factory()->hrAdmin()->create())
            ->get(route('hr.attendance-report.export', [
                'start' => '2026-11-01',
                'end' => '2026-11-26',
            ]));

        $response->assertOk()
            ->assertSee($placement->intern->user->name);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }
}
