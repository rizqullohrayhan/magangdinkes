<?php

namespace Tests\Feature;

use App\Actions\CreateOrRestore;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\AttendanceLocation;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\Institution;
use App\Models\Placement;
use App\Models\Subdivision;
use App\Models\Supervisor;
use App\Models\User;
use App\Notifications\QueuedResetPasswordNotification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Exercises archive recovery and retained uniqueness through the SDMK entry points. */
class SoftDeleteRecoveryTest extends TestCase
{
    use RefreshDatabase;

    /** Verify in-place recovery, localized feedback, field defaults and restored audit snapshots. */
    public function test_division_creation_recovers_its_id_and_leaves_children_archived(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::HR_ADMIN]));
        $division = Division::factory()->create(['code' => 'archive', 'name' => 'Lama', 'alias' => 'old']);
        $child = Subdivision::factory()->create(['division_id' => $division->id]);
        $child->delete();
        $division->delete();

        $url = route('hr.master.divisions.store');
        $input = ['code' => 'archive', 'name' => 'Baru', 'is_active' => true];
        $this->post($url, $input)->assertRedirect()->assertSessionHas('status',
            'Data archive sebelumnya telah dihapus dan kini dipulihkan dengan data baru. 1 data turunan masih diarsipkan.');
        $this->assertDatabaseCount('divisions', 1);
        $this->assertDatabaseHas('divisions', ['id' => $division->id, 'name' => 'Baru', 'alias' => null, 'deleted_at' => null]);
        $this->assertSoftDeleted($child);
        $audit = AuditLog::query()->where('action', 'restored')->where('table_name', 'divisions')->sole();
        $this->assertSame('Lama', $audit->old_values['name']);
        $this->assertNotNull($audit->old_values['deleted_at']);
        $this->assertSame('Baru', $audit->new_values['name']);
        $this->assertNull($audit->new_values['deleted_at']);
        $this->postJson($url, $input)->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->post(route('hr.master.divisions.restore-children', $division))->assertRedirect();
        $this->assertNotSoftDeleted($child);
    }

    /** Check archived and active update conflicts and the explicit restore route. */
    public function test_update_keeps_archived_keys_reserved_and_links_to_manual_recovery(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::HR_ADMIN]));
        $target = Division::factory()->create(['code' => 'target']);
        $archived = Division::factory()->create(['code' => 'reserved']);
        $archived->delete();
        $update = route('hr.master.divisions.update', $target);
        $index = route('hr.master.divisions.index', ['archive' => 1]);
        $input = ['name' => 'Ubah', 'is_active' => true];
        $this->from($index)->put($update, $input + ['code' => 'reserved'])->assertSessionHasErrors([
            'code' => 'Kode/nama ini dipakai oleh data yang telah diarsipkan. Pulihkan data tersebut atau gunakan nilai lain.',
        ])->assertSessionHas('master_restore_link', $focused = $index.'&archive_record='.$archived->id.'#archive-'.$archived->id);
        $this->get($focused)->assertOk()->assertSee('Diarsipkan')->assertSee('Pulihkan data arsip itu');
        $this->post(route('hr.master.divisions.restore', $archived))->assertRedirect();
        $this->assertNotSoftDeleted($archived);
        $this->putJson($update, $input + ['code' => 'reserved'])->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->put($update, $input + ['code' => 'target'])->assertSessionHasNoErrors();
    }

    /** Check composite identity and that manual restore rejects a live application-level duplicate. */
    public function test_composite_natural_key_and_manual_restore_conflict(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::HR_ADMIN]));
        $old = Institution::factory()->create(['name' => 'Kampus Uji']);
        $old->delete();
        $action = app(CreateOrRestore::class);
        $result = $action->handle(Institution::class, ['name' => $old->name, 'type' => $old->type]);
        $this->assertTrue($result['restored']);
        $this->assertSame($old->id, $result['model']->id);

        $archive = Institution::factory()->create(['name' => $old->name, 'type' => $old->type]);
        $archive->delete();
        $this->post(route('hr.master.institutions.restore', $archive))->assertSessionHasErrors('name');
        $this->assertSoftDeleted($archive);
    }

    /** Verify repeat recovery is rejected and missing fields use model recovery defaults. */
    public function test_repeat_recovery_does_not_insert_a_second_row(): void
    {
        $division = Division::factory()->create(['is_active' => false]);
        $division->delete();
        $action = app(CreateOrRestore::class);
        $input = ['code' => $division->code, 'name' => 'Dipulihkan'];
        $this->assertTrue($action->handle(Division::class, $input)['restored']);
        $this->assertTrue($division->fresh()->is_active);

        try {
            $action->handle(Division::class, $input);
            $this->fail('Expected a duplicate validation error.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('code', $exception->errors());
        }
        $this->assertDatabaseCount('divisions', 1);
    }

    /** Simulate a competing write at the SQL boundary and verify one retry of archive recovery. */
    public function test_unique_race_retries_archive_recovery(): void
    {
        $division = Division::factory()->create(['code' => 'race']);
        $division->delete();
        $writes = 0;
        DB::connection()->beforeExecuting(function ($sql, $bindings, $connection) use (&$writes): void {
            if (str_starts_with($sql, 'update "divisions"') && ++$writes === 1) {
                throw new UniqueConstraintViolationException($connection->getName(), $sql, $bindings, new \RuntimeException('Simulated duplicate'));
            }
        });

        $result = app(CreateOrRestore::class)->handle(Division::class, ['code' => 'race', 'name' => 'Baru']);
        $this->assertTrue($result['restored']);
        $this->assertSame($division->id, $result['model']->id);
        $this->assertSame(2, $writes);
        $this->assertDatabaseCount('divisions', 1);
    }

    /** Verify an archived placement still reserves its member and creates no account on conflict. */
    public function test_archived_placement_rejects_a_new_decision_for_the_same_member(): void
    {
        $subdivision = Subdivision::factory()->create();
        $application = Application::factory()->create(['preferred_subdivision_id' => $subdivision->id]);
        $member = $application->members()->sole();
        $placement = Placement::factory()->create([
            'application_id' => $application->id,
            'application_member_id' => $member->id,
            'subdivision_id' => $subdivision->id,
            'supervisor_id' => Supervisor::factory()->create(['subdivision_id' => $subdivision->id])->id,
            'attendance_location_id' => AttendanceLocation::factory()->create(['subdivision_id' => $subdivision->id])->id,
        ]);
        $placement->delete();

        $this->actingAs(User::factory()->hrAdmin()->create())
            ->post(route('hr.applications.accept', $application), [
                'members' => [$member->id => [
                    ...$placement->only(['subdivision_id', 'supervisor_id', 'attendance_location_id']),
                    'accepted' => true,
                    'start_date' => now()->addDay()->toDateString(),
                    'end_date' => now()->addMonth()->toDateString(),
                ]],
            ])->assertSessionHasErrors("members.{$member->id}.placement");
        $this->assertSoftDeleted($placement);
        $this->assertDatabaseCount('placements', 1);
        $this->assertDatabaseMissing('users', ['email' => $member->email]);
    }

    /** Verify account write rejection, role authorization, access revocation and link dispatch. */
    public function test_archived_account_requires_explicit_recovery_and_revokes_old_access(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => UserRole::HR_ADMIN]);
        $account = User::factory()->create(['role' => UserRole::EXECUTIVE, 'password' => 'old-account-password']);
        $account->forceFill([
            'remember_token' => 'old-remember',
            'two_factor_secret' => 'old-secret',
            'two_factor_recovery_codes' => 'old-recovery',
            'two_factor_confirmed_at' => now(),
        ])->save();
        $token = Password::createToken($account);
        DB::table('sessions')->insert(['id' => 'old-session', 'user_id' => $account->id, 'payload' => '', 'last_activity' => time()]);
        $account->delete();
        $url = route('hr.accounts.restore', $account);
        $this->actingAs(User::factory()->create(['role' => UserRole::EXECUTIVE]))
            ->post($url, ['role' => 'executive', 'is_active' => true])->assertForbidden();
        $this->actingAs($admin)->postJson(route('hr.master.supervisors.store'), [
            'email' => $account->email, 'name' => 'Akun Baru',
        ])->assertUnprocessable()->assertJsonPath('errors.email.0',
            'Email ini dipakai akun yang diarsipkan. Hubungi admin untuk memulihkannya.');
        $this->assertSoftDeleted($account);
        $this->post($url)->assertSessionHasErrors(['role', 'is_active']);
        $this->post($url, ['role' => 'executive', 'is_active' => false])->assertRedirect(route('hr.accounts.archived'));

        $account->refresh();
        $this->assertNotSoftDeleted($account);
        $this->assertFalse($account->is_active);
        $this->assertFalse(Hash::check('old-account-password', $account->password));
        $this->assertNull($account->remember_token);
        $this->assertNull($account->two_factor_secret);
        $this->assertNull($account->two_factor_recovery_codes);
        $this->assertNull($account->two_factor_confirmed_at);
        $this->assertFalse(Password::tokenExists($account, $token));
        $this->assertDatabaseMissing('sessions', ['id' => 'old-session']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'restored', 'table_name' => 'users', 'record_id' => $account->id]);
        Notification::assertSentTo($account, QueuedResetPasswordNotification::class);
    }

    /** Verify repeated master seeding recovers known archived rows without adding duplicates. */
    public function test_master_seed_is_repeatable_with_archived_rows(): void
    {
        $this->seed();
        $record = Division::query()->where('code', 'sdmk')->sole();
        $count = Division::withTrashed()->count();
        $record->delete();
        $this->seed();
        $this->assertNotSoftDeleted($record);
        $this->assertDatabaseCount('divisions', $count);
    }
}
