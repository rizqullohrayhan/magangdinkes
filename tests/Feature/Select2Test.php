<?php

namespace Tests\Feature;

use App\Enums\EducationLevel;
use App\Enums\UserRole;
use App\Models\Institution;
use App\Models\Placement;
use App\Models\Project;
use App\Models\Supervisor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

/** Verify shared select markup and the visibility and response contract of remote choices. */
class Select2Test extends TestCase
{
    use RefreshDatabase;

    /** Require enhancement on every Blade select other than the local demo role switch. */
    public function test_blade_selects_use_shared_enhancement(): void
    {
        foreach (File::allFiles(resource_path('views')) as $file) {
            preg_match_all('/<select\b[^>]*>/s', $file->getContents(), $matches);
            foreach ($matches[0] as $tag) {
                if ($file->getFilename() === 'topbar.blade.php' && str_contains($tag, 'id="demo-role"')) {
                    continue;
                }

                $this->assertStringContainsString('data-select2', $tag, $file->getRelativePathname());
            }
        }
    }

    /** Render nested old input and validation feedback with the requested enum options. */
    public function test_component_renders_accessible_enum_options_with_old_input_and_errors(): void
    {
        [$original, $old] = EducationLevel::cases();
        $this->withSession(['_old_input' => ['members' => [['level' => $old->value]]]]);
        $this->app['request']->setLaravelSession($this->app['session.store']);
        $errors = new ViewErrorBag;
        $errors->put('default', new MessageBag(['members.0.level' => ['Jenjang wajib diisi.']]));
        $this->app['view']->share('errors', $errors);

        $view = $this->blade(
            '<x-select id="level" name="members[0][level]" label="Jenjang" placeholder="Pilih jenjang" :options="$options" :selected="$original" :disabled-options="$disabled" required />',
            ['options' => collect(EducationLevel::cases()), 'original' => $original, 'disabled' => [$original->value]],
        )->assertSee('for="level"', false)
            ->assertSee('data-placeholder="Pilih jenjang"', false)
            ->assertSee('aria-describedby="level-error"', false)
            ->assertSee('is-invalid')
            ->assertSee('Jenjang wajib diisi.')
            ->assertSee('value="'.$old->value.'" selected', false)
            ->assertSee($old->label());
        $this->assertMatchesRegularExpression('/value="'.preg_quote($original->value, '/').'"\s+disabled/', (string) $view);
    }

    /** Public searches return 20 IDs and labels per page using one institution query each. */
    public function test_public_lookup_validates_search_and_paginates_without_extra_queries(): void
    {
        foreach (range(1, 23) as $number) {
            Institution::factory()->create(['name' => sprintf('Kampus Pilihan %02d', $number)]);
        }
        Institution::factory()->create(['name' => 'Sekolah lainnya']);

        $this->getJson(route('public.lookups.institutions', ['q' => 'K']))
            ->assertUnprocessable()->assertJsonValidationErrors('q');

        foreach ([1 => 20, 2 => 3] as $page => $count) {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $response = $this->getJson(route('public.lookups.institutions', ['q' => 'pilihan', 'page' => $page]))
                ->assertOk()->assertJsonCount($count, 'results')
                ->assertJsonPath('pagination.more', $page === 1);
            $queries = collect(DB::getQueryLog())->filter(fn (array $query) => str_contains($query['query'], 'institutions'));
            DB::disableQueryLog();

            $this->assertCount(1, $queries);
            foreach ($response->json('results') as $result) {
                $this->assertSame(['id', 'text'], array_keys($result));
                $this->assertStringContainsString('Kampus Pilihan', $result['text']);
            }
        }
    }

    /** Supervisor choices are restricted to the actor's active placements and their own project. */
    public function test_project_lookup_excludes_other_supervisors_and_existing_project_members(): void
    {
        $supervisor = Supervisor::factory()->create();
        $project = Project::factory()->create(['created_by' => $supervisor->user_id, 'subdivision_id' => $supervisor->subdivision_id]);
        $available = Placement::factory()->create(['supervisor_id' => $supervisor->id]);
        $existing = Placement::factory()->create(['supervisor_id' => $supervisor->id]);
        $other = Placement::factory()->create();
        $inactive = Placement::factory()->completed()->create(['supervisor_id' => $supervisor->id]);
        $project->members()->attach($existing);
        foreach ([$available, $existing, $other, $inactive] as $placement) {
            $placement->intern->user->update(['name' => 'Peserta Uji '.$placement->id]);
        }
        $url = route('sv.lookups.project-placements', ['project' => $project, 'q' => 'Peserta']);

        $this->actingAs($supervisor->user)->getJson($url)->assertExactJson([
            'results' => [['id' => $available->id, 'text' => 'Peserta Uji '.$available->id]],
            'pagination' => ['more' => false],
        ]);
        $this->getJson(route('hr.lookups.audit-users', ['q' => 'Peserta']))->assertForbidden();
        $this->actingAs($other->supervisor->user)->getJson($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => UserRole::HR_ADMIN]))->getJson($url)->assertForbidden();
    }

    /** Placement forms can only search active supervisors attached to the selected subdivision. */
    public function test_subdivision_lookup_only_returns_eligible_supervisors(): void
    {
        $eligible = Supervisor::factory()->create();
        $inactive = Supervisor::factory()->create(['subdivision_id' => $eligible->subdivision_id]);
        $elsewhere = Supervisor::factory()->create();
        $eligible->user->update(['name' => 'Pembimbing Aktif']);
        $inactive->user->update(['name' => 'Pembimbing Nonaktif', 'is_active' => false]);
        $elsewhere->user->update(['name' => 'Pembimbing Lain']);

        $parameters = ['q' => 'pembimbing', 'subdivision_id' => $eligible->subdivision_id];
        $this->actingAs(User::factory()->create(['role' => UserRole::HR_ADMIN]))
            ->getJson(route('hr.lookups.subdivision-supervisors', $parameters))
            ->assertExactJson([
                'results' => [['id' => $eligible->id, 'text' => 'Pembimbing Aktif ('.$eligible->subdivision->name.')']],
                'pagination' => ['more' => false],
            ]);
    }
}
