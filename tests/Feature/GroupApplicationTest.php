<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\PlacementStatus;
use App\Models\Application;
use App\Models\ApplicationMember;
use App\Models\AttendanceLocation;
use App\Models\Intern;
use App\Models\Placement;
use App\Models\Subdivision;
use App\Models\SubdivisionQuota;
use App\Models\Supervisor;
use App\Models\User;
use App\Notifications\ApplicationGroupSummaryNotification;
use App\Notifications\PlacementLifecycleNotification;
use App\Notifications\QueuedResetPasswordNotification;
use App\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GroupApplicationTest extends TestCase
{
    use RefreshDatabase;

    /** Confirm an old address after an actual email change and skip its entire group in bulk. */
    public function test_old_email_suggestion_prevents_bulk_account_creation(): void
    {
        Notification::fake();
        $intern = Intern::factory()->create();
        $owner = $intern->user;
        $old = $owner->email;
        $this->actingAs($owner)->post(route('email.store'), ['current_password' => 'password', 'new_email' => 'updated@example.test'])->assertSessionHasNoErrors();
        $notice = Notification::sent(new \Illuminate\Notifications\AnonymousNotifiable, \App\Notifications\EmailChangeNotification::class,
            fn ($mail) => $mail->label === 'Konfirmasi')->sole();
        [$url, $token] = explode('#', $notice->url);
        $this->post($url, compact('token'))->assertSee('masuk kembali');
        $row = $this->placementInput(2, 3);
        $application = Application::factory()->create(['preferred_subdivision_id' => $row['subdivision_id'], 'email' => $old]);
        $member = $application->members()->sole();
        $this->actingAs(User::factory()->hrAdmin()->create());
        $this->get(route('hr.applications.show', $application))->assertOk()->assertSee('updated@example.test')->assertSee('Bukan orang yang sama');
        $this->post(route('hr.applications.bulk-accept'), [
            'select_all' => 1, 'filter' => ['status' => 'submitted', 'search' => ''],
            'supervisor_id' => $row['supervisor_id'], 'attendance_location_id' => $row['attendance_location_id'],
            'use_requested_period' => 1,
        ])->assertSessionHas('status', '0 berhasil, 1 dilewati.')->assertSessionHas('bulk_skipped', fn ($items) => str_contains($items[0]['reason'], 'Konfirmasi identitas'));
        $this->assertDatabaseCount('placements', 0);
        $this->post(route('hr.applications.accept', $application), $row)->assertSessionHasErrors('confirmed_user_id');
        $this->post(route('hr.applications.accept', $application), $row + ['confirmed_user_id' => $owner->id])->assertSessionHasNoErrors();
        $this->assertSame($intern->id, $member->refresh()->intern_id);
        $this->assertDatabaseMissing('users', ['email' => $old]);
        Notification::assertSentTo($owner, PlacementLifecycleNotification::class);
        Notification::assertNotSentTo($owner, QueuedResetPasswordNotification::class);
    }

    /** Pair student numbers with normalized schools from both profiles and historical members. */
    public function test_school_and_number_suggestions_and_distinct_person_choice(): void
    {
        Notification::fake();
        $intern = Intern::factory()->create(['student_number' => 'Ab 123', 'institution_name' => 'Universitas ABC']);
        $input = ['student_number' => 'aB123', 'institution_name' => '  universitas  abc '];
        $application = Application::factory()->create($input);
        $matches = app(\App\Services\ApplicantIdentityService::class);
        $this->assertSame($intern->user_id, $matches->suggestions($application, $application->members)->sole()->sole()->id);
        $other = Application::factory()->create(['institution_name' => 'Sekolah lain'] + $input);
        $this->assertEmpty($matches->suggestions($other, $other->members)->sole());
        Application::factory()->create($input + ['intern_id' => $intern->id]);
        $intern->update(['student_number' => '999', 'institution_name' => 'Sekolah baru']);
        $this->assertSame($intern->user_id, $matches->suggestions($application, $application->members)->sole()->sole()->id);
        $this->actingAs(User::factory()->hrAdmin()->create());
        $row = $this->placementInput(2, 3);
        $url = route('hr.applications.accept', $application);
        $this->post($url, $row)->assertSessionHasErrors('confirmed_user_id');
        $this->post($url, $row + ['confirmed_user_id' => 'new'])->assertSessionHasNoErrors();
        $this->assertNotSame($intern->id, $application->refresh()->intern_id);
        $conflict = Application::factory()->create(['email' => $intern->user->email]);
        $this->post(route('hr.applications.accept', $conflict), $row + ['confirmed_user_id' => 'new'])->assertSessionHasErrors('email');
    }

    /** A different email cannot conceal an active assignment when SDMK confirms the same student. */
    public function test_number_match_blocks_duplicate_placement_and_skips_mixed_bulk_group(): void
    {
        Notification::fake();
        $student = Intern::factory()->create();
        $active = Placement::factory()->active()->create(['intern_id' => $student->id]);
        $row = $this->placementInput(2, 2);
        $group = Application::factory()->create(['institution_name' => $student->institution_name, 'preferred_subdivision_id' => $row['subdivision_id']]);
        $new = $group->members()->sole();
        $returning = ApplicationMember::factory()->for($group)->create(['student_number' => $student->student_number]);
        $this->actingAs(User::factory()->hrAdmin()->create());
        $this->get(route('hr.applications.show', $group))->assertOk()->assertSee('Masih ada penempatan aktif atau terjadwal');
        $this->post(route('hr.applications.bulk-accept'), [
            'ids' => [$group->id], 'supervisor_id' => $row['supervisor_id'], 'attendance_location_id' => $row['attendance_location_id'],
            'use_requested_period' => 1,
        ])->assertSessionHas('status', '0 berhasil, 1 dilewati.');
        $this->post(route('hr.applications.accept', $group), ['members' => [
            $new->id => $row + ['accepted' => 1],
            $returning->id => $row + ['accepted' => 1, 'confirmed_user_id' => $student->user_id],
        ]])->assertSessionHasErrors("members.{$returning->id}.start_date");
        $this->assertDatabaseMissing('users', ['email' => $new->email]);
        $this->assertDatabaseMissing('placements', ['application_id' => $group->id]);
        $this->assertSame(PlacementStatus::ACTIVE, $active->fresh()->status);
    }

    /** Require explicit confirmation, then keep the old account, profile snapshot and history. */
    public function test_returning_applicant_reuses_the_confirmed_account_without_resetting_password(): void
    {
        Notification::fake();
        $intern = Intern::factory()->create(['student_number' => 'NIM-LAMA', 'major' => 'Jurusan lama']);
        $old = Placement::factory()->completed()->create(['intern_id' => $intern->id]);
        $account = $intern->user;
        $application = Application::factory()->create(['email' => $account->email, 'major' => 'Jurusan baru']);
        $member = $application->members()->sole();
        $row = $this->placementInput(1, 2) + ['accepted' => 1];
        $this->actingAs(User::factory()->hrAdmin()->create());
        $url = route('hr.applications.accept', $application);
        $this->get(route('hr.applications.show', $application))->assertOk()
            ->assertSee("Email ini sudah terdaftar atas nama {$account->name} (NIM NIM-LAMA)")
            ->assertSee('Jurusan baru');
        $this->post($url, ['members' => [$member->id => $row]])
            ->assertSessionHasErrors("members.{$member->id}.confirmed_user_id");
        $this->post($url, ['members' => [$member->id => $row + ['confirmed_user_id' => $account->id + 999]]])
            ->assertSessionHasErrors("members.{$member->id}.confirmed_user_id");
        $userCount = User::count();
        $this->post($url, ['members' => [$member->id => $row + ['confirmed_user_id' => $account->id]]])
            ->assertSessionHasNoErrors();
        $this->assertSame($userCount, User::count());
        $this->assertSame($intern->id, $member->refresh()->placement->intern_id);
        $this->assertSame(PlacementStatus::COMPLETED, $old->refresh()->status);
        $this->assertSame('Jurusan lama', $intern->refresh()->major);
        $this->assertSame('Jurusan baru', $member->major);
        $this->assertSame($account->password, $account->fresh()->password);
        Notification::assertNotSentTo($account, QueuedResetPasswordNotification::class);
        Notification::assertSentTo($account, PlacementLifecycleNotification::class);
    }

    /** Reject pending intake for scheduled venues and reject overlapping historical periods at approval. */
    public function test_reapplication_rejects_active_or_overlapping_placements(): void
    {
        Notification::fake();
        Storage::fake('local');
        $intern = Intern::factory()->create();
        $row = $this->placementInput(2, 2);
        $active = Placement::factory()->create([
            'intern_id' => $intern->id, 'start_date' => now()->addDays(20), 'end_date' => now()->addDays(30),
        ]);
        $this->submit(Subdivision::findOrFail($row['subdivision_id']), ['0' => ['email' => $intern->user->email] + $this->memberInput()])
            ->assertSessionHasErrors('members.0.email');

        $application = Application::factory()->create(['email' => $intern->user->email]);
        $member = $application->members()->sole();
        $this->actingAs(User::factory()->hrAdmin()->create());
        $url = route('hr.applications.accept', $application);
        $decision = ['members' => [$member->id => $row + ['accepted' => 1, 'confirmed_user_id' => $intern->user_id]]];
        $this->post($url, $decision)->assertSessionHasErrors("members.{$member->id}.start_date");
        $active->update([
            'status' => PlacementStatus::COMPLETED,
            'start_date' => now()->subDays(2), 'end_date' => $row['start_date'],
        ]);
        $this->post($url, $decision)->assertSessionHasErrors("members.{$member->id}.start_date");
        $this->assertDatabaseMissing('placements', ['application_member_id' => $member->id]);
    }

    /** Link the returning member, update an opted-in profile and create the new member independently. */
    public function test_mixed_group_updates_only_the_confirmed_and_opted_in_profile(): void
    {
        Notification::fake();
        $intern = Intern::factory()->create(['major' => 'Jurusan lama']);
        $application = Application::factory()->create([
            'email' => $intern->user->email, 'major' => 'Jurusan baru', 'institution_name' => 'Kampus baru',
        ]);
        $returning = $application->members()->sole();
        $new = ApplicationMember::factory()->for($application)->create();
        $row = $this->placementInput(2, 2) + ['accepted' => 1];
        $this->actingAs(User::factory()->hrAdmin()->create());
        $userCount = User::count();
        $this->post(route('hr.applications.accept', $application), ['members' => [
            $returning->id => $row + ['confirmed_user_id' => $intern->user_id, 'update_profile' => true],
            $new->id => $row,
        ]])->assertSessionHasNoErrors();

        $this->assertSame($userCount + 1, User::count());
        $this->assertSame($intern->id, $returning->refresh()->intern_id);
        $this->assertNotSame($intern->id, $new->refresh()->intern_id);
        $this->assertSame('Jurusan baru', $intern->refresh()->major);
        $this->assertSame('Kampus baru', $intern->institution_name);
        $this->assertSame('Kampus baru', $application->refresh()->institution_name);
        Notification::assertNotSentTo($intern->user, QueuedResetPasswordNotification::class);
    }

    /** Keep an archived account archived and route SDMK to the existing recovery screen. */
    public function test_archived_returning_account_cannot_be_linked_even_with_confirmation(): void
    {
        $intern = Intern::factory()->create();
        $user = $intern->user;
        $user->delete();
        $application = Application::factory()->create(['email' => $user->email]);
        $member = $application->members()->sole();
        $this->actingAs(User::factory()->hrAdmin()->create());
        $this->get(route('hr.applications.show', $application))->assertOk()->assertSee('Pulihkan akun');
        $this->post(route('hr.applications.accept', $application), [
            'members' => [$member->id => $this->placementInput(1, 2) + ['accepted' => 1, 'confirmed_user_id' => $user->id]],
        ])->assertSessionHasErrors("members.{$member->id}.email");
        $this->assertSoftDeleted($user);
        $this->assertDatabaseMissing('placements', ['application_member_id' => $member->id]);
    }

    public function test_public_form_validates_members_and_preserves_row_input(): void
    {
        Storage::fake('local');
        Notification::fake();
        app(SettingService::class)->set('application_max_members', 2);
        $subdivision = Subdivision::factory()->create();

        $this->submit($subdivision, [])->assertSessionHasErrors('members');
        $first = $this->memberInput();
        $second = $this->memberInput();

        $this->submit($subdivision, [$first, $second, $this->memberInput()])->assertSessionHasErrors('members');
        $this->submit($subdivision, [$first, [
            ...$second, 'email' => strtoupper($first['email']), 'student_number' => $first['student_number'], 'full_name' => '',
        ]], ['cover_letter_date' => now()->addDay()->toDateString()])
            ->assertSessionHasErrors(['members.1.email', 'members.1.student_number', 'members.1.full_name', 'cover_letter_date'])
            ->assertSessionHasInput('members.1.phone', $second['phone']);

        $this->submit($subdivision, [$first, $second])->assertRedirect(route('status'));
        $application = Application::query()->sole();
        $this->assertSame($first['email'], $application->email);
        $this->assertSame('R1/DEMO', $application->cover_letter_number);
        $this->assertCount(2, $application->members);
        $this->assertSame($first['email'], $application->members->sole('is_leader', true)->email);
        Storage::disk('local')->assertExists($application->cover_letter_path);

        $this->submit($subdivision, [$this->memberInput(), $second])->assertSessionHasErrors('members.1.email');
        $this->assertDatabaseCount('applications', 1);
    }

    public function test_group_decisions_place_three_members_individually_and_hide_personal_data_publicly(): void
    {
        Notification::fake();
        $rows = [$this->placementInput(1, 1), $this->placementInput(1, 2), $this->placementInput(1, 3)];
        $application = Application::factory()->create(['preferred_subdivision_id' => $rows[0]['subdivision_id']]);
        ApplicationMember::factory()->count(3)->for($application)->create();
        $members = $application->members()->orderBy('id')->get();
        $decisions = [];
        foreach ($rows as $index => $row) {
            $decisions[$members[$index]->id] = ['accepted' => 1, ...$row];
        }
        $rejectedId = $members[3]->id;
        $decisions[$rejectedId] = ['accepted' => 0, 'rejection_reason' => 'Catatan privat tentang anggota.'];

        $this->actingAs(User::factory()->intern()->create())
            ->get(route('hr.applications.show', $application))->assertForbidden();
        $admin = User::factory()->hrAdmin()->create();
        $this->actingAs($admin)->get(route('hr.applications.show', $application))
            ->assertOk()->assertSee($members[3]->student_number);
        $this->getJson(route('hr.applications.data', ['search' => ['value' => $members[2]->email]]))
            ->assertOk()->assertJsonPath('data.0.members_count', 4);

        $this->post(route('hr.applications.accept', $application), ['members' => array_replace($decisions, [$rejectedId => ['accepted' => 0]])])->assertSessionHasErrors("members.{$rejectedId}.rejection_reason");

        $this->from(route('hr.applications.show', $application))
            ->post(route('hr.applications.accept', $application), ['members' => $decisions])
            ->assertRedirect(route('hr.applications.show', $application))->assertSessionHasNoErrors();

        foreach ($rows as $index => $row) {
            $this->assertDatabaseHas('placements', \Illuminate\Support\Arr::except($row, ['start_date', 'end_date']) + [
                'application_id' => $application->id, 'application_member_id' => $members[$index]->id, 'status' => 'active',
            ]);
            $placement = $members[$index]->placement()->sole();
            $this->assertSame($row['start_date'], $placement->start_date->toDateString());
            $this->assertSame($row['end_date'], $placement->end_date->toDateString());
            Notification::assertSentTo($members[$index]->refresh()->intern->user, QueuedResetPasswordNotification::class);
            $this->assertDatabaseHas('audit_logs', [
                'table_name' => 'application_members', 'record_id' => $members[$index]->id, 'action' => 'application_member_verified',
            ]);
        }
        Notification::assertSentTo($application->refresh()->intern->user, ApplicationGroupSummaryNotification::class,
            fn ($notification) => count($notification->members) === 4);
        $this->assertSame(ApplicationStatus::ACCEPTED, $application->refresh()->status);
        $this->assertSame(ApplicationStatus::REJECTED, $members[3]->refresh()->status);
        $this->assertSame($decisions[$rejectedId]['rejection_reason'], $members[3]->rejection_reason);

        $this->withSession(['captcha_answer' => 6])->post(route('status.submit'), [
            'tracking_code' => $application->tracking_code, 'captcha' => '6',
        ])->assertOk()->assertSeeText('Anggota diterima: 3 | Ditolak: 1')
            ->assertDontSee($members[3]->full_name)->assertDontSee($members[3]->email)
            ->assertDontSee('Catatan privat tentang anggota.');
    }

    public function test_group_rolls_back_when_second_row_exceeds_quota_and_bulk_skips_whole_group(): void
    {
        Notification::fake();
        $row = $this->placementInput(1, 1);
        $group = Application::factory()->create([
            'preferred_subdivision_id' => $row['subdivision_id'],
            'requested_start_date' => $row['start_date'],
            'requested_end_date' => $row['end_date'],
        ]);
        $second = ApplicationMember::factory()->for($group)->create();
        $admin = User::factory()->hrAdmin()->create();
        $userCount = User::query()->count();

        $this->actingAs($admin)->post(route('hr.applications.accept', $group), [
            'members' => $group->members()->get()->mapWithKeys(fn ($member) => [$member->id => $row + ['accepted' => 1]])->all(),
        ])->assertSessionHasErrors("members.{$second->id}.subdivision_id");
        $this->assertDatabaseCount('users', $userCount);
        $this->assertDatabaseCount('placements', 0);
        Notification::assertNothingSent();

        $single = Application::factory()->create($group->only('preferred_subdivision_id', 'requested_start_date', 'requested_end_date'));
        $this->post(route('hr.applications.bulk-accept'), [
            'ids' => [$group->id, $single->id], 'supervisor_id' => $row['supervisor_id'],
            'attendance_location_id' => $row['attendance_location_id'], 'use_requested_period' => 1,
        ])->assertSessionHas('bulk_skipped_count', 1);
        $this->assertSame(ApplicationStatus::SUBMITTED, $group->refresh()->status);
        $this->assertSame(ApplicationStatus::ACCEPTED, $single->refresh()->status);
        $this->assertSame(0, $group->placements()->count());
        $this->assertDatabaseCount('placements', 1);
    }

    public function test_editing_and_cancelling_one_placement_leaves_other_group_members_unchanged(): void
    {
        Notification::fake();
        $first = $this->placementInput(1, 1);
        $second = $this->placementInput(1, 2);
        $group = Application::factory()->create();
        $leader = $group->members()->sole();
        $member = ApplicationMember::factory()->for($group)->create();
        $this->actingAs(User::factory()->hrAdmin()->create())->post(route('hr.applications.accept', $group), [
            'members' => [$leader->id => $first + ['accepted' => 1], $member->id => $second + ['accepted' => 1]],
        ])->assertSessionHasNoErrors();

        $ownPlacement = $leader->placement()->sole();
        $otherPlacement = $member->placement()->sole();
        $this->getJson(route('hr.placements.data', [
            'application_code' => $group->tracking_code, 'subdivision_id' => $second['subdivision_id'], 'supervisor_id' => $second['supervisor_id'],
        ]))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $otherPlacement->id);
        $this->put(route('hr.placements.update', $ownPlacement), $second)->assertSessionHasErrors('subdivision_id');
        $this->put(route('hr.placements.update', $ownPlacement), [
            ...$first, 'end_date' => now()->addDays(15)->toDateString(),
        ])->assertSessionHasNoErrors();
        $this->assertSame(now()->addDays(15)->toDateString(), $ownPlacement->refresh()->end_date->toDateString());

        $this->post(route('hr.placements.cancel', $ownPlacement), [
            'cancellation_reason' => 'Peserta mengundurkan diri.',
            'cancellation_effective_date' => today()->toDateString(),
        ])->assertSessionHasNoErrors();
        $this->assertSame(PlacementStatus::CANCELLED, $ownPlacement->refresh()->status);
        $this->assertSame(PlacementStatus::ACTIVE, $otherPlacement->refresh()->status);
        $this->assertSame($second['subdivision_id'], $otherPlacement->subdivision_id);
        $this->assertSame($second['supervisor_id'], $otherPlacement->supervisor_id);
        $this->assertSame($second['attendance_location_id'], $otherPlacement->attendance_location_id);
        $this->assertSame($second['start_date'], $otherPlacement->start_date->toDateString());
        $this->assertSame($second['end_date'], $otherPlacement->end_date->toDateString());
    }

    public function test_all_members_can_be_rejected_with_reasons_and_no_accounts(): void
    {
        Notification::fake();
        $group = Application::factory()->create();
        $member = ApplicationMember::factory()->for($group)->create();
        $leader = $group->members()->where('is_leader', true)->sole();

        $this->actingAs(User::factory()->hrAdmin()->create())->post(route('hr.applications.accept', $group), [
            'members' => [
                $leader->id => ['accepted' => 0, 'rejection_reason' => 'Dokumen belum lengkap.'],
                $member->id => ['accepted' => 0, 'rejection_reason' => 'Periode tidak sesuai.'],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertSame(ApplicationStatus::REJECTED, $group->refresh()->status);
        $this->assertSame(ApplicationStatus::REJECTED, $leader->refresh()->status);
        $this->assertSame('Periode tidak sesuai.', $member->refresh()->rejection_reason);
        $this->assertDatabaseCount('interns', 0);
        $this->assertDatabaseCount('placements', 0);
        Notification::assertSentOnDemand(ApplicationGroupSummaryNotification::class);
    }

    public function test_non_overlapping_members_can_use_one_slot_on_different_dates(): void
    {
        Notification::fake();
        $row = $this->placementInput(1, 1);
        $later = [...$row, 'start_date' => now()->addDays(12)->toDateString(), 'end_date' => now()->addDays(20)->toDateString()];
        $group = Application::factory()->create(['preferred_subdivision_id' => $row['subdivision_id']]);
        $leader = $group->members()->sole();
        $other = ApplicationMember::factory()->for($group)->create();

        $this->actingAs(User::factory()->hrAdmin()->create())->post(route('hr.applications.accept', $group), [
            'members' => [$leader->id => $row + ['accepted' => 1], $other->id => $later + ['accepted' => 1]],
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, $group->placements()->active()->count());
        $this->getJson(route('hr.placement-options', [
            'start_date' => now()->addDays(21)->toDateString(), 'end_date' => now()->addDays(25)->toDateString(),
        ]))->assertOk()->assertJsonPath('subdivisions.0.remaining', 1)
            ->assertJsonPath('subdivisions.0.capacity', 1)
            ->assertJsonStructure(['subdivisions' => [['usage_changes']]]);
        $this->getJson(route('hr.placement-options', [
            'start_date' => $later['start_date'], 'end_date' => $later['end_date'],
        ]))->assertOk()->assertJsonPath('subdivisions.0.remaining', 0)
            ->assertJsonPath("subdivisions.0.usage_changes.{$later['start_date']}", 1);
    }

    public function test_migration_backfills_legacy_leader_and_links_existing_placement(): void
    {
        $application = Application::factory()->accepted()->create(['student_number' => null]);
        $placement = Placement::factory()->create(['application_id' => $application->id]);
        $migration = require database_path('migrations/2026_12_05_000001_add_application_members_and_group_placements.php');
        $migration->down();
        $migration->up();

        $member = $application->members()->sole();
        $this->assertTrue($member->is_leader);
        $this->assertNull($member->student_number);
        $this->assertSame($application->email, $member->email);
        $this->assertSame(ApplicationStatus::ACCEPTED, $member->status);
        $this->assertSame($member->id, $placement->fresh()->application_member_id);
    }

    private function memberInput(): array
    {
        $member = ApplicationMember::factory()->make(['application_id' => null]);

        return $member->only(['full_name', 'email', 'phone', 'student_number', 'major'])
            + ['education_level' => $member->education_level->value];
    }

    private function submit(Subdivision $subdivision, array $members, array $override = [])
    {
        return $this->withSession(['captcha_answer' => 9])->from(route('apply'))->post(route('apply.submit'), $override + [
            'members' => $members, 'address' => 'Surabaya', 'institution_name' => 'Kampus Uji',
            'preferred_subdivision_id' => $subdivision->id, 'requested_start_date' => now()->toDateString(),
            'requested_end_date' => now()->addDays(10)->toDateString(),
            'cover_letter_number' => 'R1/DEMO', 'cover_letter_date' => now()->toDateString(),
            'cover_letter_signer_position' => 'Ketua Program Studi', 'cover_letter_place' => 'Surabaya',
            'cover_letter' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
            'data_consent' => '1', 'captcha' => '9',
        ]);
    }

    private function placementInput(int $quota, int $offset): array
    {
        $subdivision = Subdivision::factory()->create();
        SubdivisionQuota::factory()->create([
            'subdivision_id' => $subdivision->id, 'quota' => $quota,
        ]);

        return [
            'subdivision_id' => $subdivision->id,
            'supervisor_id' => Supervisor::factory()->create(['subdivision_id' => $subdivision->id])->id,
            'attendance_location_id' => AttendanceLocation::factory()->create(['subdivision_id' => $subdivision->id])->id,
            'start_date' => now()->addDays($offset)->toDateString(),
            'end_date' => now()->addDays($offset + 10)->toDateString(),
        ];
    }
}
