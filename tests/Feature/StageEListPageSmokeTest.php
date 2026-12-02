<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Supervisor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StageEListPageSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_authorized_role_can_render_its_list_pages(): void
    {
        $admin = User::factory()->hrAdmin()->create();
        $this->actingAs($admin);
        foreach ([
            'hr.applications', 'hr.placements', 'hr.attendance-report', 'hr.certificate-requests',
            'hr.audit-logs', 'hr.evaluations',
            'hr.master.divisions.index', 'hr.master.subdivisions.index', 'hr.master.quotas.index',
            'hr.master.locations.index', 'hr.master.grade-components.index', 'hr.master.institutions.index',
            'hr.master.supervisors.index',
        ] as $route) {
            $this->get(route($route))->assertOk();
        }

        $supervisor = Supervisor::factory()->create();
        $this->actingAs($supervisor->user);
        foreach ([
            'sv.interns', 'sv.approvals.outside-radius', 'sv.approvals.corrections', 'sv.approvals.leaves',
            'sv.activity-logs', 'sv.final-reports', 'sv.projects', 'sv.board', 'sv.evaluations',
        ] as $route) {
            $this->get(route($route))->assertOk();
        }

        $intern = User::factory()->intern()->create();
        $this->actingAs($intern);
        foreach ([
            'in.attendance', 'in.leaves', 'in.corrections', 'in.activity-logs', 'in.tasks',
            'in.final-report', 'in.certificate',
        ] as $route) {
            $this->get(route($route))->assertOk();
        }

        $executive = User::factory()->executive()->create();
        $this->actingAs($executive)->get(route('ex.certificates'))->assertOk();
    }
}
