<?php

namespace Tests\Feature;

use App\Enums\CertificateStatus;
use App\Enums\PlacementStatus;
use App\Jobs\GenerateCertificateDraft;
use App\Models\Attendance;
use App\Models\Certificate;
use App\Models\CertificateDraftRequest;
use App\Models\Evaluation;
use App\Models\FinalReport;
use App\Models\Placement;
use App\Models\User;
use App\Notifications\CertificateIssuedNotification;
use App\Services\CertificatePdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class CertificateIssuanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Notification::fake();
    }

    public function test_every_eligibility_condition_and_duplicate_is_checked(): void
    {
        $this->actingAs(User::factory()->hrAdmin()->create());
        $placement = $this->placement();
        $url = route('hr.certificates.create', $placement);
        $this->post($url)->assertSessionHasErrors('certificate');
        Evaluation::factory()->locked()->create(['placement_id' => $placement->id]);
        $this->post($url)->assertSessionHasErrors('certificate');
        FinalReport::factory()->approved()->create(['placement_id' => $placement->id]);
        $this->post($url)->assertSessionHasErrors('certificate');
        Attendance::factory()->present()->create(['placement_id' => $placement->id, 'date' => $placement->start_date]);

        $this->post($url)->assertSessionHasNoErrors();
        $this->post($url)->assertSessionHasErrors('certificate');
        $this->assertDatabaseCount('certificates', 1);
    }

    public function test_single_draft_is_ready_synchronously_and_can_be_regenerated(): void
    {
        Queue::fake();
        $admin = User::factory()->hrAdmin()->create();
        $placement = $this->eligiblePlacement();
        $this->actingAs($admin)->post(route('hr.certificates.create', $placement))->assertSessionHasNoErrors();
        Queue::assertNothingPushed();

        $certificate = $placement->certificate()->sole();
        $this->assertSame(CertificateStatus::Draft, $certificate->status);
        $this->assertTrue(Str::isUlid($certificate->verification_code));
        $this->assertNull($certificate->number);
        $this->assertSame($placement->intern->user->name, $certificate->printed_name);
        $path = $certificate->draft_path;
        $this->assertStringStartsWith('%PDF-', Storage::disk('local')->get($path));
        $response = $this->get(route('hr.certificates.draft', $certificate))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('inline;', $response->headers->get('Content-Disposition'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'certificate_draft_downloaded', 'record_id' => $certificate->id]);
        $this->post(route('hr.certificates.regenerate', $certificate))->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($path);
        Storage::disk('local')->assertExists($certificate->refresh()->draft_path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'certificate_draft_regenerated', 'record_id' => $certificate->id]);
    }

    /**
     * Ensure SDMK can inspect the rendered PDF inline without persisting a draft or file.
     *
     * @return void
     */
    public function test_hr_can_preview_certificate_pdf_without_saving_a_draft(): void
    {
        $placement = Placement::factory()->active()->create();

        $response = $this->actingAs(User::factory()->hrAdmin()->create())
            ->get(route('hr.certificates.preview', $placement));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeaderContains('content-disposition', 'inline');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertDatabaseCount('certificates', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    /**
     * Keep the temporary preview limited to authenticated SDMK accounts in local or testing environments.
     *
     * @return void
     */
    public function test_certificate_preview_rejects_guests_other_roles_and_production(): void
    {
        $placement = Placement::factory()->active()->create();
        $url = route('hr.certificates.preview', $placement);

        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->intern()->create())->get($url)->assertForbidden();

        $this->app->instance('env', 'production');
        $this->actingAs(User::factory()->hrAdmin()->create())->get($url)->assertNotFound();
        $this->assertDatabaseCount('certificates', 0);
    }

    public function test_bulk_request_stays_pending_until_the_job_creates_the_pdf(): void
    {
        Queue::fake();
        $placement = $this->eligiblePlacement();
        $ineligible = $this->placement();
        $this->actingAs(User::factory()->hrAdmin()->create())->post(route('hr.certificates.bulk'), [
            'ids' => [$placement->id, $ineligible->id],
        ])->assertSessionHas('status', '2 draft masuk antrean. Maksimal 200 penempatan per aksi.');
        Queue::assertPushed(GenerateCertificateDraft::class, 2);
        $this->assertDatabaseCount('certificates', 0);
        $this->getJson(route('hr.certificates.data'))->assertOk()->assertSee('Sedang diproses');
        $this->post(route('hr.certificates.create', $placement))->assertSessionHasErrors('certificate');

        foreach (CertificateDraftRequest::query()->orderBy('id')->get() as $request) {
            app()->call([new GenerateCertificateDraft($request->id), 'handle']);
        }
        $this->assertDatabaseCount('certificates', 1);
        $this->assertDatabaseMissing('certificate_draft_requests', ['placement_id' => $placement->id]);
        $this->assertNotNull(CertificateDraftRequest::query()->where('placement_id', $ineligible->id)->sole()->error);
        Storage::disk('local')->assertExists($placement->certificate()->sole()->draft_path);
    }

    public function test_pdf_generation_failure_leaves_no_row_or_file(): void
    {
        $placement = $this->eligiblePlacement();
        $this->mock(CertificatePdfService::class)->shouldReceive('render')
            ->once()->andThrow(new RuntimeException('render failed'));

        $this->actingAs(User::factory()->hrAdmin()->create())->post(route('hr.certificates.create', $placement))
            ->assertSessionHasErrors(['certificate' => 'Draft PDF gagal dibuat atau disimpan. Silakan coba lagi.']);
        $this->assertDatabaseCount('certificates', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_issuing_replacing_and_revoking_validate_input_and_audit_changes(): void
    {
        $admin = User::factory()->hrAdmin()->create();
        $placement = $this->eligiblePlacement();
        $this->actingAs($admin)->post(route('hr.certificates.create', $placement))->assertSessionHasNoErrors();
        $certificate = $placement->certificate()->sole();
        $url = route('hr.certificates.issue', $certificate);
        Certificate::factory()->issued()->create(['number' => 'DUPLICATE']);
        $this->post($url, $this->finalInput('DUPLICATE'))->assertSessionHasErrors('number');
        $this->post($url, $this->finalInput() + ['reason' => 'Catatan'])->assertSessionHasNoErrors();
        $this->assertSame(CertificateStatus::ISSUED, $certificate->refresh()->status);
        $this->assertSame(PlacementStatus::COMPLETED, $placement->refresh()->status);
        $this->assertSame($admin->id, $certificate->issued_by);
        $this->assertSame('2026-12-05', $certificate->issue_date->toDateString());
        $this->assertSame('400.7/123/102.1/2026', $certificate->number);
        Notification::assertSentTo($placement->intern->user, CertificateIssuedNotification::class);
        $oldFile = $certificate->file_path;

        $this->post($url, [...$this->finalInput(), 'final' => UploadedFile::fake()->create('text.txt', 10, 'text/plain'), 'reason' => 'Perbaikan'])
            ->assertSessionHasErrors('final');
        $this->post($url, [...$this->finalInput(), 'final' => UploadedFile::fake()->create('final.pdf', 5121, 'application/pdf'), 'reason' => 'Perbaikan'])
            ->assertSessionHasErrors('final');
        $this->post($url, $this->finalInput())->assertSessionHasErrors('reason');
        $this->post(route('hr.certificates.regenerate', $certificate))->assertSessionHasErrors('certificate');
        $this->post($url, $this->finalInput() + ['reason' => 'Perbaikan metadata PDF'])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($oldFile);
        Storage::disk('local')->assertExists($certificate->refresh()->file_path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'certificate_final_replaced', 'record_id' => $certificate->id]);

        $this->post(route('hr.certificates.revoke', $certificate))->assertSessionHasErrors('revocation_reason');
        $this->post(route('hr.certificates.revoke', $certificate), ['revocation_reason' => 'Kesalahan dokumen pendukung'])->assertSessionHasNoErrors();
        $this->assertSame(CertificateStatus::REVOKED, $certificate->refresh()->status);
        $this->assertNotNull($certificate->revoked_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'certificate_revoked', 'record_id' => $certificate->id]);
    }

    public function test_verification_and_role_boundaries_keep_draft_and_personal_data_private(): void
    {
        $placement = $this->eligiblePlacement();
        $participant = $placement->intern->user;
        $draft = Certificate::factory()->draft()->for($placement)->create(['printed_name' => 'Nama Pribadi Draft']);
        $this->get(route('certificate.verify.code', $draft->verification_code))->assertOk()
            ->assertSee('BELUM DITERBITKAN')->assertDontSee('Nama Pribadi Draft');
        $this->actingAs($participant)->get(route('in.certificate.download', $draft))->assertNotFound();
        $this->get(route('hr.certificates.draft', $draft))->assertForbidden();
        foreach ([User::factory()->executive()->create(), User::factory()->supervisor()->create(), $participant] as $user) {
            $this->actingAs($user)->post(route('hr.certificates.create', $placement))->assertForbidden();
            $this->post(route('hr.certificates.issue', $draft), $this->finalInput())->assertForbidden();
            $this->post(route('hr.certificates.revoke', $draft), ['revocation_reason' => 'Alasan'])->assertForbidden();
        }

        $this->assertFalse(Route::has('ex.certificates'));
        $this->assertFalse(Route::has('ex.certificates.decide'));
        $this->actingAs(User::factory()->executive()->create())->get(route('ex.dashboard'))
            ->assertOk()->assertSee('Sertifikat Draft')->assertDontSee('Antrean Persetujuan');
        $this->get(route('ex.certificate-register'))->assertOk();

        $issued = Certificate::factory()->issued()->for($this->eligiblePlacement())->create([
            'number' => str_repeat('A', 100),
        ]);
        $certificateOwner = $issued->placement->intern;
        Storage::disk('local')->put($issued->file_path, '%PDF-final');
        $response = $this->actingAs($certificateOwner->user)->get(route('in.certificate.download', $issued))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('inline;', $response->headers->get('Content-Disposition'));
        $this->assertDatabaseHas('audit_logs', ['user_id' => $certificateOwner->user_id, 'action' => 'certificate_downloaded', 'record_id' => $issued->id]);
        $this->get(route('certificate.verify.code', $issued->verification_code))->assertOk()
            ->assertSee('SAH')->assertSee($issued->number)->assertSee($issued->printed_name)->assertDontSee($certificateOwner->phone);
        $this->withSession(['captcha_answer' => 7])->post(route('verify.submit'), ['number' => $issued->number, 'captcha' => '7'])
            ->assertSessionHas('cert.status', 'sah');
    }

    public function test_migration_converts_legacy_pending_statuses_and_preserves_other_rows(): void
    {
        $requested = Certificate::factory()->requested()->create(['verification_code' => null]);
        $approved = Certificate::factory()->approved()->create();
        $rejected = Certificate::factory()->rejected()->create();
        $issued = Certificate::factory()->issued()->create(['issue_date' => null]);
        $migration = require database_path('migrations/2026_12_05_000003_revise_certificate_issuance.php');
        $migration->down();
        $migration->up();

        $this->assertSame(CertificateStatus::Draft, $requested->refresh()->status);
        $this->assertTrue(Str::isUlid($requested->verification_code));
        $this->assertSame(CertificateStatus::Draft, $approved->refresh()->status);
        $this->assertSame(CertificateStatus::REJECTED, $rejected->refresh()->status);
        $this->assertSame(CertificateStatus::ISSUED, $issued->refresh()->status);
        $this->assertSame($issued->issued_at->toDateString(), $issued->issue_date->toDateString());
    }

    private function placement(): Placement
    {
        $date = now()->subWeek()->startOfWeek()->toDateString();

        return Placement::factory()->active()->create(['start_date' => $date, 'end_date' => $date]);
    }

    private function eligiblePlacement(): Placement
    {
        $placement = $this->placement();
        Evaluation::factory()->locked()->create(['placement_id' => $placement->id]);
        FinalReport::factory()->approved()->create(['placement_id' => $placement->id]);
        Attendance::factory()->present()->create(['placement_id' => $placement->id, 'date' => $placement->start_date]);

        return $placement;
    }

    private function finalInput(string $number = '400.7/123/102.1/2026'): array
    {
        return [
            'number' => $number,
            'issue_date' => '2026-12-05',
            'final' => UploadedFile::fake()->create('final.pdf', 20, 'application/pdf'),
        ];
    }
}
