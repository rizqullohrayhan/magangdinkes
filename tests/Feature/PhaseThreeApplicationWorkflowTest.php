<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\EducationLevel;
use App\Enums\PlacementStatus;
use App\Models\Application;
use App\Models\AttendanceLocation;
use App\Models\Division;
use App\Models\Institution;
use App\Models\Placement;
use App\Models\Subdivision;
use App\Models\SubdivisionQuota;
use App\Models\Supervisor;
use App\Models\User;
use App\Notifications\ApplicationRejectedNotification;
use App\Notifications\QueuedResetPasswordNotification;
use App\Services\SubdivisionQuotaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseThreeApplicationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_application_stores_private_pdf_creates_tracking_history_and_requires_consent(): void
    {
        Storage::fake('local');
        [$division, $subdivision] = $this->subdivisionWithQuota(4);
        $institution = Institution::factory()->create();

        $response = $this->withSession(['captcha_answer' => 9])->post(route('apply.submit'), [
            ...$this->applicationInput($subdivision, [
                'institution_id' => $institution->id,
                'institution_name' => '',
            ]),
            'captcha' => '9',
            'data_consent' => '1',
            'cover_letter' => UploadedFile::fake()->create('surat-pengantar.pdf', 150, 'application/pdf'),
        ]);

        $response->assertRedirect(route('status'))->assertSessionHas('tracking_code');
        $application = Application::query()->firstOrFail();

        $this->assertSame(ApplicationStatus::SUBMITTED, $application->status);
        $this->assertSame($division->id, $application->preferred_division_id);
        $this->assertSame($institution->name, $application->institution_name);
        $this->assertMatchesRegularExpression('/^PKL-\d{4}-[A-HJ-NP-Z2-9]{6}$/', $application->tracking_code);
        $this->assertCount(1, $application->histories);
        $this->assertStringContainsString('persetujuan', $application->histories->first()->note);
        Storage::disk('local')->assertExists($application->cover_letter_path);

        $this->withSession(['captcha_answer' => 9])->from(route('apply'))->post(route('apply.submit'), [
            ...$this->applicationInput($subdivision, ['email' => $application->email]),
            'captcha' => '9', 'data_consent' => '1',
            'cover_letter' => UploadedFile::fake()->create('surat-duplikat.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('members.0.email');
        $this->assertDatabaseCount('applications', 1);
    }

    public function test_public_status_lookup_returns_timeline_without_applicant_personal_data(): void
    {
        $application = Application::factory()->submitted()->create([
            'full_name' => 'Nama Rahasia Pemohon',
            'email' => 'rahasia@example.test',
            'phone' => '081234567890',
            'student_number' => 'NIM-RAHASIA-99',
        ]);

        $this->withSession(['captcha_answer' => 6])->post(route('status.submit'), [
            'tracking_code' => $application->tracking_code,
            'captcha' => '6',
        ])->assertOk()
            ->assertSee($application->tracking_code)
            ->assertSee('Diajukan')
            ->assertDontSee('Nama Rahasia Pemohon')
            ->assertDontSee('rahasia@example.test')
            ->assertDontSee('081234567890')
            ->assertDontSee('NIM-RAHASIA-99');

        $this->withSession(['captcha_answer' => 6])->post(route('status.submit'), [
            'tracking_code' => 'PKL-2026-AAAAAA', 'captcha' => '6',
        ])->assertOk()->assertSee('Kode pelacakan tidak ditemukan.');
    }

    public function test_only_sdmk_can_download_private_application_letter(): void
    {
        Storage::fake('local');
        $application = Application::factory()->submitted()->create(['cover_letter_path' => 'application-letters/private.pdf']);
        Storage::disk('local')->put($application->cover_letter_path, '%PDF-private');

        $this->get(route('hr.applications.cover-letter', $application))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->intern()->create())
            ->get(route('hr.applications.cover-letter', $application))->assertForbidden();
        $this->actingAs(User::factory()->hrAdmin()->create())
            ->get(route('hr.applications.cover-letter', $application))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', "inline; filename=Surat-Pengantar-{$application->tracking_code}.pdf");
    }

    public function test_rejection_requires_reason_updates_history_and_queues_email(): void
    {
        Notification::fake();
        $admin = User::factory()->hrAdmin()->create();
        $application = Application::factory()->submitted()->create();

        $this->actingAs($admin)->from(route('hr.applications'))->post(route('hr.applications.reject', $application), [])
            ->assertSessionHasErrors('reason');

        $this->post(route('hr.applications.reject', $application), ['reason' => 'Dokumen belum memenuhi persyaratan.'])
            ->assertRedirect();

        $application->refresh();
        $this->assertSame(ApplicationStatus::REJECTED, $application->status);
        $this->assertSame($admin->id, $application->verified_by);
        $this->assertNotNull($application->verified_at);
        $this->assertCount(2, $application->histories);
        $this->assertSame(ApplicationStatus::REJECTED, $application->histories()->latest('id')->value('status'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'application_rejected', 'record_id' => $application->id]);
        Notification::assertSentOnDemand(ApplicationRejectedNotification::class);
    }

    public function test_applicant_with_full_preference_can_be_placed_elsewhere_and_receives_account_setup_email(): void
    {
        Notification::fake();
        [$division, $fullSubdivision] = $this->subdivisionWithQuota(1);
        [$otherDivision, $availableSubdivision] = $this->subdivisionWithQuota(1);
        $fullSupervisor = Supervisor::factory()->create(['subdivision_id' => $fullSubdivision->id]);
        $fullLocation = AttendanceLocation::factory()->create(['subdivision_id' => $fullSubdivision->id]);
        Placement::factory()->active()->create([
            'subdivision_id' => $fullSubdivision->id,
            'supervisor_id' => $fullSupervisor->id,
            'attendance_location_id' => $fullLocation->id,
            'start_date' => now()->addDays(1)->toDateString(),
            'end_date' => now()->addDays(20)->toDateString(),
        ]);
        $availableSupervisor = Supervisor::factory()->create(['subdivision_id' => $availableSubdivision->id]);
        $availableLocation = AttendanceLocation::factory()->create(['subdivision_id' => $availableSubdivision->id]);
        $application = Application::factory()->submitted()->create([
            'preferred_subdivision_id' => $fullSubdivision->id,
            'preferred_division_id' => $division->id,
            'requested_start_date' => now()->addDays(1)->toDateString(),
            'requested_end_date' => now()->addDays(20)->toDateString(),
        ]);
        $admin = User::factory()->hrAdmin()->create();
        $period = $this->placementInput($availableSubdivision, $availableSupervisor, $availableLocation);

        $this->get(route('apply'))
            ->assertOk()
            ->assertSee('kuota penuh')
            ->assertSee($availableSubdivision->name);

        $this->actingAs($admin)->from(route('hr.applications'))
            ->post(route('hr.applications.accept', $application), [
                ...$this->placementInput($fullSubdivision, $fullSupervisor, $fullLocation),
            ])->assertSessionHasErrors('subdivision_id');

        $this->post(route('hr.applications.accept', $application), $period)->assertRedirect();

        $application->refresh();
        $this->assertSame(ApplicationStatus::ACCEPTED, $application->status);
        $this->assertSame($admin->id, $application->verified_by);
        $this->assertCount(2, $application->histories);
        $this->assertSame($availableSubdivision->id, $application->placement->subdivision_id);
        $this->assertSame(PlacementStatus::ACTIVE, $application->placement->status);
        $this->assertNotNull($application->intern->consented_at);
        $this->assertSame($application->student_number, $application->intern->student_number);
        $this->assertDatabaseHas('audit_logs', ['action' => 'application_accepted', 'record_id' => $application->id]);
        Notification::assertSentTo($application->intern->user, QueuedResetPasswordNotification::class);
        $this->assertSame(0, app(SubdivisionQuotaService::class)->remainingForPeriod(
            $availableSubdivision->id, $period['start_date'], $period['end_date']
        ));
    }

    public function test_second_competing_acceptance_cannot_overbook_a_quota(): void
    {
        [$division, $subdivision] = $this->subdivisionWithQuota(1);
        $supervisor = Supervisor::factory()->create(['subdivision_id' => $subdivision->id]);
        $location = AttendanceLocation::factory()->create(['subdivision_id' => $subdivision->id]);
        $first = Application::factory()->submitted()->create(['preferred_subdivision_id' => $subdivision->id, 'preferred_division_id' => $division->id]);
        $second = Application::factory()->submitted()->create(['preferred_subdivision_id' => $subdivision->id, 'preferred_division_id' => $division->id]);
        $period = $this->placementInput($subdivision, $supervisor, $location);
        $period['start_date'] = now()->addYears(3)->toDateString();
        $period['end_date'] = now()->addYears(3)->addDays(19)->toDateString();

        $this->getJson(route('public.quota-options', [
            'start_date' => $period['start_date'], 'end_date' => $period['end_date'],
        ]))->assertOk()->assertJsonPath("groups.{$division->name}.0.remaining", 1);

        $this->actingAs(User::factory()->hrAdmin()->create());
        $this->post(route('hr.applications.accept', $first), $period)->assertRedirect();
        $this->post(route('hr.applications.accept', $second), $period)->assertSessionHasErrors('subdivision_id');

        $this->assertSame(1, Placement::query()->active()->where('subdivision_id', $subdivision->id)->count());
        $this->assertSame(ApplicationStatus::SUBMITTED, $second->fresh()->status);
    }

    /** Count same-day occupancy, including inclusive boundaries and placement edits. */
    public function test_quota_counts_peak_usage_over_the_requested_dates(): void
    {
        [, $subdivision] = $this->subdivisionWithQuota(2);
        $start = now()->addYears(3)->startOfMonth();
        $end = $start->copy()->addDays(20);
        $secondStart = $start->copy()->addDays(10);
        Placement::factory()->active()->create([
            'subdivision_id' => $subdivision->id,
            'start_date' => $start->toDateString(),
            'end_date' => $secondStart->copy()->subDay()->toDateString(),
        ]);
        $second = Placement::factory()->active()->create([
            'subdivision_id' => $subdivision->id,
            'start_date' => $secondStart->toDateString(),
            'end_date' => $end->toDateString(),
        ]);

        $service = app(SubdivisionQuotaService::class);
        $this->assertSame(1, $service->remainingForPeriod($subdivision->id, $start->toDateString(), $end->toDateString()));

        $second->update(['start_date' => $secondStart->copy()->subDay()->toDateString()]);
        $this->assertSame(0, $service->remainingForPeriod($subdivision->id, $start->toDateString(), $end->toDateString()));
        $this->assertSame(1, $service->remainingForPeriod($subdivision->id, $start->toDateString(), $end->toDateString(), $second->id));
    }

    /** @return array{0: Division, 1: Subdivision} */
    private function subdivisionWithQuota(int $capacity): array
    {
        $division = Division::factory()->create();
        $subdivision = Subdivision::factory()->create(['division_id' => $division->id]);
        SubdivisionQuota::factory()->create([
            'subdivision_id' => $subdivision->id,
            'quota' => $capacity,
        ]);

        return [$division, $subdivision];
    }

    /** @return array<string, mixed> */
    private function applicationInput(Subdivision $subdivision, array $overrides = []): array
    {
        $data = array_merge([
            'full_name' => 'Pemohon '.config('app.name'),
            'email' => 'pemohon.'.fake()->unique()->numerify('######').'@example.test',
            'phone' => '081234567890',
            'student_number' => 'NIM-2026-001',
            'major' => 'Kesehatan Masyarakat',
            'education_level' => EducationLevel::BACHELOR->value,
            'address' => 'Surabaya, Jawa Timur',
            'institution_name' => 'Universitas Contoh',
            'preferred_subdivision_id' => $subdivision->id,
            'requested_start_date' => now()->addDays(1)->toDateString(),
            'requested_end_date' => now()->addDays(20)->toDateString(),
        ], $overrides);
        $keys = ['full_name', 'email', 'phone', 'student_number', 'major', 'education_level'];

        return Arr::except($data, $keys) + [
            'members' => [Arr::only($data, $keys)],
            'cover_letter_number' => '01/DEMO',
            'cover_letter_date' => now()->toDateString(),
            'cover_letter_signer_position' => 'Ketua Program Studi',
            'cover_letter_place' => 'Surabaya',
        ];
    }

    /** @return array{subdivision_id:int, supervisor_id:int, attendance_location_id:int, start_date:string, end_date:string} */
    private function placementInput(Subdivision $subdivision, Supervisor $supervisor, AttendanceLocation $location): array
    {
        return [
            'subdivision_id' => $subdivision->id,
            'supervisor_id' => $supervisor->id,
            'attendance_location_id' => $location->id,
            'start_date' => now()->addDays(1)->toDateString(),
            'end_date' => now()->addDays(20)->toDateString(),
        ];
    }
}
