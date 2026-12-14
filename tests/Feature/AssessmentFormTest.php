<?php

namespace Tests\Feature;

use App\Enums\PlacementStatus;
use App\Models\Evaluation;
use App\Models\EvaluationDetail;
use App\Models\GradeComponent;
use App\Models\Intern;
use App\Models\Placement;
use App\Models\Supervisor;
use App\Models\User;
use App\Services\AssessmentFormPdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Verify printable results, placement boundaries and rubric maintenance. */
class AssessmentFormTest extends TestCase
{
    use RefreshDatabase;

    /** Exercise downloads across the lock lifecycle and verify escaped rubric columns. @return void */
    public function test_form_access_and_content(): void
    {
        $placement = Placement::factory()->active()->create();
        $intern = $placement->intern;
        $intern->update(['student_number' => '2026001']);
        $intern->user->update(['name' => 'Ayu Lestari']);
        $evaluation = Evaluation::factory()->create(['placement_id' => $placement->id, 'locked_at' => null, 'final_score' => 87]);
        $hr = User::factory()->hrAdmin()->create();
        $users = ['sv' => $placement->supervisor->user, 'in' => $intern->user, 'hr' => $hr];
        foreach ($users as $prefix => $user) {
            $urls[$prefix] = route($prefix.'.evaluations.download', $evaluation);
            $this->actingAs($user)->get($urls[$prefix])->assertForbidden();
        }

        foreach (['Disiplin', 'Kerja sama'] as $index => $name) {
            $component = GradeComponent::factory()->create([
                'name' => $name, 'sort_order' => $index,
                'desc_kurang' => 'Perlu "arahan" & latihan < 55',
                'desc_cukup' => "Cukup mandiri\nsesuai prosedur",
                'desc_baik' => 'Sangat baik dalam '.$name,
            ]);
            EvaluationDetail::factory()->create([
                'evaluation_id' => $evaluation->id, 'grade_component_id' => $component->id,
                'score' => $index ? 90 : 80, 'weight_snapshot' => $index ? 70 : 30,
            ]);
        }
        $evaluation->update(['locked_at' => now()]);
        $this->view('pdf.formulir-penilaian', app(AssessmentFormPdfService::class)->form($evaluation)->getData())
            ->assertSeeInOrder(['Ayu Lestari', 'Disiplin', 'Perlu &quot;arahan&quot; &amp; latihan &lt; 55',
                'Cukup mandiri<br', 'Sangat baik dalam Disiplin', '80.00', 'Kerja sama', 'Perlu &quot;arahan&quot;',
                'Cukup mandiri<br', 'Sangat baik dalam Kerja sama', '90.00', 'Jumlah', '87.00'], false);

        foreach ($users as $prefix => $user) {
            $response = $this->actingAs($user)->get($urls[$prefix])->assertOk()
                ->assertHeader('Content-Type', 'application/pdf')->assertDownload('formulir-penilaian-2026001-ayu-lestari.pdf');
            $this->assertStringStartsWith('%PDF-', $response->getContent());
        }
        $this->actingAs(Intern::factory()->create()->user)->get($urls['in'])->assertForbidden();
        $this->actingAs(Supervisor::factory()->create()->user)->get($urls['sv'])->assertForbidden();
        $this->actingAs($hr)->post(route('hr.evaluations.unlock', $evaluation), ['reason' => 'Koreksi nilai'])->assertRedirect();
        $this->actingAs($intern->user)->get($urls['in'])->assertForbidden();
        $this->get(route('in.placements.history'))->assertSee('Tersedia setelah nilai dikunci');
        $evaluation->refresh()->update(['locked_at' => now()]);
        $placement->update(['status' => PlacementStatus::COMPLETED]);
        $this->actingAs($users['sv'])->get(route('sv.evaluations'))->assertOk()->assertSee($urls['sv']);
        $this->actingAs($intern->user)->get(route('in.placements.history'))->assertOk()->assertSee($urls['in']);
        $placement->update(['status' => PlacementStatus::CANCELLED]);
        foreach ($users as $prefix => $user) {
            $this->actingAs($user)->get($urls[$prefix])->assertForbidden();
        }
    }

    /** Check all optional text bands on creation, validation and clearing. @return void */
    public function test_hr_rubric(): void
    {
        $this->actingAs(User::factory()->hrAdmin()->create());
        $data = ['name' => 'Komunikasi', 'sort_order' => 1, 'weight' => 100, 'is_active' => 1];
        $bands = ['desc_kurang' => 'Kurang', 'desc_cukup' => 'Cukup', 'desc_baik' => 'Baik'];
        $this->post(route('hr.master.grade-components.store'), $data + $bands)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('grade_components', $bands);
        $url = route('hr.master.grade-components.update', GradeComponent::sole());
        $this->put($url, $data + array_fill_keys(array_keys($bands), str_repeat('x', 301)))
            ->assertSessionHasErrors(array_keys($bands));
        $this->put($url, $data + ['desc_kurang' => null, 'desc_cukup' => 'Sedang', 'desc_baik' => 'Bagus'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('grade_components', ['desc_kurang' => null, 'desc_cukup' => 'Sedang', 'desc_baik' => 'Bagus']);
    }
}
