<?php

namespace Tests\Feature;

use App\Enums\PlacementStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Intern;
use App\Models\Placement;
use App\Models\Supervisor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Exercises self-service profile access, validation, private files and credential rotation. */
class ProfileTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Verify the profile prefers an active placement and falls back to the latest placement.
     *
     * @return void
     */
    public function test_intern_profile_shows_active_or_latest_placement_subdivision(): void
    {
        $intern = Intern::factory()->create();
        $active = Placement::factory()->for($intern)->active()->create();
        $latest = Placement::factory()->for($intern)->completed()->create([
            'start_date' => today()->subDays(7),
        ]);

        $this->actingAs($intern->user)->get(route('in.profile.show'))
            ->assertOk()
            ->assertSee($active->subdivision->division->name.' / '.$active->subdivision->name)
            ->assertDontSee($latest->subdivision->division->name.' / '.$latest->subdivision->name);

        $active->update(['status' => PlacementStatus::COMPLETED]);

        $this->get(route('in.profile.show'))
            ->assertOk()
            ->assertSee($latest->subdivision->division->name.' / '.$latest->subdivision->name);
    }

    /**
     * Provide all supported profile route groups and roles.
     *
     * @return array
     */
    public static function roles(): array
    {
        return [
            'SDMK' => ['hr', UserRole::HR_ADMIN],
            'Pembimbing' => ['sv', UserRole::SUPERVISOR],
            'Peserta' => ['in', UserRole::INTERN],
            'Pimpinan' => ['ex', UserRole::EXECUTIVE],
        ];
    }

    /**
     * Verify the role uses its own contact record and ignores submitted identity and foreign IDs.
     *
     * @param string $prefix
     * @param UserRole $role
     * @return void
     */
    #[DataProvider('roles')]
    public function test_role_can_view_and_update_only_its_own_allowed_fields(string $prefix, UserRole $role): void
    {
        $user = User::factory()->create(['role' => $role]);
        $other = User::factory()->create(['role' => $role, 'name' => 'Identitas pengguna lain']);
        $record = match ($role) {
            UserRole::INTERN => Intern::factory()->for($user)->create(),
            UserRole::SUPERVISOR => Supervisor::factory()->for($user)->create(),
            default => $user,
        };
        $identity = $user->only(['name', 'email', 'role']);
        $studentNumber = $record->student_number;
        $oldPhone = $record->phone;

        $assignment = $record instanceof Supervisor
            ? $record->subdivision->division->name.' / '.$record->subdivision->name
            : '— / —';

        $this->actingAs($user)->get(route($prefix.'.profile.show', ['user' => $other->id]))
            ->assertOk()->assertSee($user->name)->assertDontSee($other->name)
            ->assertSee('Divisi/Subdivisi')->assertSee($assignment)
            ->assertSee('Hubungi SDMK untuk mengubah data ini');
        $this->assertFalse(Gate::allows('access-profile', $other));
        $this->get(route(($prefix === 'hr' ? 'in' : 'hr').'.profile.show'))->assertForbidden();
        $this->get(route($prefix.'.profile.show').'/'.$other->id)->assertNotFound();

        $this->patchJson(route($prefix.'.profile.contact'), ['phone' => 'huruf'])
            ->assertUnprocessable()->assertJsonValidationErrors('phone');

        $this->patch(route($prefix.'.profile.contact'), [
            'user_id' => $other->id,
            'name' => 'Nama palsu',
            'email' => 'palsu@example.test',
            'role' => 'hr_admin',
            'nim' => 'palsu',
            'student_number' => 'palsu',
            'phone' => '+62 812-3456-789',
            'address' => 'Alamat baru',
            'emergency_contact_name' => 'Nama kontak',
            'emergency_contact_relationship' => 'Saudara',
            'emergency_contact_phone' => '0812345678',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame($identity, $user->refresh()->only(['name', 'email', 'role']));
        $record->refresh();
        $this->assertSame($studentNumber, $record->student_number);
        $this->assertSame('+62 812-3456-789', $record->phone);
        $this->assertNull($other->refresh()->phone);

        $audit = AuditLog::query()->where('action', 'profile_contact_updated')->sole();
        $this->assertSame($user->id, $audit->user_id);
        $this->assertSame($oldPhone, $audit->old_values['phone']);
        $this->assertSame('+62 812-3456-789', $audit->new_values['phone']);

        if ($role === UserRole::INTERN) {
            $this->assertSame('Alamat baru', $record->address);
            $this->assertSame('Nama kontak', $record->emergency_contact_name);
            $this->assertSame('Saudara', $record->emergency_contact_relationship);
            $this->assertSame('0812345678', $record->emergency_contact_phone);
            $this->patchJson(route($prefix.'.profile.contact'), [
                'emergency_contact_phone' => 'huruf',
                'address' => str_repeat('x', 2001),
            ])->assertUnprocessable()->assertJsonValidationErrors(['emergency_contact_phone', 'address']);
        } else {
            $this->assertSame(['phone' => '+62 812-3456-789'], $audit->new_values);
        }
    }

    /**
     * Verify current password, confirmation, database session revocation and secret-free auditing.
     *
     * @return void
     */
    public function test_password_change_rotates_credentials_and_revokes_other_sessions(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->hrAdmin()->create();
        $oldHash = $user->password;
        $oldRemember = $user->remember_token;
        $route = route('hr.profile.password');
        $this->actingAs($user);
        $this->putJson($route, [
            'current_password' => 'salah',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ])->assertUnprocessable()->assertJsonValidationErrors('current_password');

        $this->putJson($route, [
            'current_password' => 'password',
            'password' => 'password-baru',
            'password_confirmation' => 'berbeda',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');

        $this->assertSame($oldHash, $user->refresh()->password);
        $other = User::factory()->create();
        DB::table('sessions')->insert([
            ['id' => 'other-device', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()],
            ['id' => 'other-account', 'user_id' => $other->id, 'payload' => '', 'last_activity' => time()],
        ]);

        $this->put($route, [
            'current_password' => 'password',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('password-baru', $user->refresh()->password));
        $this->assertNotSame($oldRemember, $user->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'other-device']);
        $this->assertDatabaseHas('sessions', ['id' => 'other-account']);
        $this->get(route('hr.profile.show'))->assertOk();

        $audit = AuditLog::query()->where('action', 'profile_password_changed')->sole();
        $this->assertNull($audit->old_values);
        $this->assertNull($audit->new_values);

        $this->withSession(['password_hash_web' => Auth::guard('web')->hashPasswordForCookie($oldHash)])
            ->get(route('hr.profile.show'))->assertRedirect(route('login'));
    }

    /**
     * Verify the per-account password attempt limit and keep credentials out of session flash data.
     *
     * @return void
     */
    public function test_password_attempts_are_throttled_and_credentials_are_not_flashed(): void
    {
        $this->actingAs(User::factory()->executive()->create());
        $route = route('ex.profile.password');
        $input = ['current_password' => 'salah', 'password' => 'password-baru', 'password_confirmation' => 'password-baru'];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->put($route, $input)->assertSessionHasErrors('current_password')
                ->assertSessionMissing('_old_input.current_password')
                ->assertSessionMissing('_old_input.password')
                ->assertSessionMissing('_old_input.password_confirmation');
        }

        $this->put($route, $input)->assertTooManyRequests();
    }

    /**
     * Verify actual image validation, private ownership, replacement, deletion and sanitized audits.
     *
     * @return void
     */
    public function test_photo_lifecycle_is_private_and_validates_file_content(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $owner = User::factory()->hrAdmin()->create();
        $other = User::factory()->hrAdmin()->create();
        $upload = route('hr.profile.photo.upload');
        $download = route('hr.profile.photo.download');
        $this->actingAs($owner);
        $validPng = UploadedFile::fake()->image('original.png');
        $truncatedPng = substr($validPng->getContent(), 0, 33);

        foreach ([
            UploadedFile::fake()->image('too-large.png')->size(2049),
            UploadedFile::fake()->image('too-wide.png', 2049, 10),
            UploadedFile::fake()->createWithContent('fake.jpg', 'plain text'),
            UploadedFile::fake()->createWithContent('fake.png', "\x89PNG\r\n\x1a\n"),
            UploadedFile::fake()->createWithContent('truncated.png', $truncatedPng),
        ] as $file) {
            $this->postJson($upload, ['photo' => $file])->assertUnprocessable()->assertJsonValidationErrors('photo');
        }

        $this->post($upload, ['photo' => $validPng])
            ->assertRedirect()->assertSessionHasNoErrors();
        $oldPath = $owner->refresh()->profile_photo_path;
        $this->assertStringStartsWith('profile-photos/', $oldPath);
        $this->assertStringNotContainsString('original', $oldPath);
        Storage::disk('local')->assertExists($oldPath);
        Storage::disk('public')->assertMissing($oldPath);
        $this->get($download)->assertDownload('foto-profil.png');

        $this->flushSession();
        $this->actingAs($other)->get($download.'?user='.$owner->id)->assertNotFound();
        $this->delete(route('hr.profile.photo.delete', ['user' => $owner->id]))->assertRedirect();
        Storage::disk('local')->assertExists($oldPath);

        $this->flushSession();
        $this->actingAs($owner);
        $this->post($upload, ['photo' => UploadedFile::fake()->image('replacement.jpg')])
            ->assertRedirect()->assertSessionHasNoErrors();
        $newPath = $owner->refresh()->profile_photo_path;
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($newPath);

        $this->delete(route('hr.profile.photo.delete'))->assertRedirect();
        $this->assertNull($owner->refresh()->profile_photo_path);
        Storage::disk('local')->assertMissing($newPath);
        $this->get($download)->assertNotFound();

        $audits = AuditLog::query()->whereIn('action', ['profile_photo_updated', 'profile_photo_removed'])->get();
        $this->assertCount(3, $audits);
        foreach ($audits as $audit) {
            $this->assertNull($audit->old_values);
            $this->assertNull($audit->new_values);
        }
    }

    /**
     * Redirect guests before profile or photo actions can be reached.
     *
     * @return void
     */
    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('in.profile.show'))->assertRedirect(route('login'));
        $this->get(route('in.profile.photo.download'))->assertRedirect(route('login'));
        $this->patch(route('in.profile.contact'))->assertRedirect(route('login'));
        $this->put(route('in.profile.password'))->assertRedirect(route('login'));
    }
}
