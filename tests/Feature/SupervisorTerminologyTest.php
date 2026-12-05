<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Application;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SupervisorTerminologyTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_term_is_absent_from_user_facing_sources(): void
    {
        $directories = ['resources/views', 'lang', 'app/Notifications', 'database/seeders'];
        $paths = [base_path('config/menu.php'), public_path('js/app.js')];

        foreach ($directories as $directory) {
            foreach (File::allFiles(base_path($directory)) as $file) {
                $paths[] = $file->getPathname();
            }
        }

        // These exact demo email addresses identify existing accounts when the seeder is rerun.
        $legacyDemoEmails = [
            "'pembina@dinkes.test'",
            "'ratna.pembina@dinkes.test'",
            "'budi.pembina@dinkes.test'",
        ];

        foreach ($paths as $path) {
            $source = File::get($path);
            if (realpath($path) === realpath(database_path('seeders/DemoSeeder.php'))) {
                $source = str_replace($legacyDemoEmails, '', $source);
            }

            $this->assertDoesNotMatchRegularExpression('/pembina(?![\p{L}\p{N}_])/iu', $source, $path);
        }
    }

    public function test_supervisor_label_and_stored_role(): void
    {
        $user = User::factory()->supervisor()->create();

        $this->assertSame('Pembimbing', UserRole::SUPERVISOR->label());
        $this->assertSame('supervisor', UserRole::SUPERVISOR->value);
        $this->assertSame(UserRole::SUPERVISOR, $user->refresh()->role);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'role' => 'supervisor']);
    }

    public function test_dashboard_demo_picker_menu_and_placement_form_use_the_new_label(): void
    {
        $this->app['env'] = 'local';
        config(['app.demo_roles' => true]);

        $this->actingAs(User::factory()->supervisor()->create())
            ->get('/pembimbing')
            ->assertOk()
            ->assertSeeText('Panel Pembimbing')
            ->assertSeeText('Peserta Bimbingan')
            ->assertSee('selected>Pembimbing</option>', false);

        $this->actingAs(User::factory()->hrAdmin()->create())
            ->get(route('hr.applications'))
            ->assertOk()
            ->assertSee('href="'.route('hr.master.supervisors.index').'" class="nav-link ">Pembimbing</a>', false)
            ->assertSee('for="bulk-supervisor">Pembimbing</label>', false);

        $this->get(route('hr.applications.show', Application::factory()->create()))
            ->assertOk()
            ->assertSee('data-supervisor-placeholder="Pilih pembimbing"', false);
    }

    public function test_legacy_url_redirects_permanently_and_the_destination_checks_role(): void
    {
        $this->assertSame('/pembimbing', route('sv.dashboard', absolute: false));
        $this->get('/pembina')->assertStatus(301)->assertRedirect('/pembimbing');
        $this->get('/pembina/persetujuan/izin?search=surat%20sakit')
            ->assertStatus(301)
            ->assertRedirect('/pembimbing/persetujuan/izin?search=surat%20sakit');

        $this->actingAs(User::factory()->intern()->create())
            ->get('/pembimbing/persetujuan/izin')
            ->assertForbidden();
    }
}
