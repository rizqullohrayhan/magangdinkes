<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\EducationLevel;
use App\Enums\LetterStatus;
use App\Models\AcceptanceLetter;
use App\Models\Application;
use App\Models\ApplicationMember;
use App\Models\AttendanceLocation;
use App\Models\LetterTemplateVersion;
use App\Models\Subdivision;
use App\Models\SubdivisionQuota;
use App\Models\Supervisor;
use App\Models\User;
use App\Notifications\AcceptanceLetterIssuedNotification;
use App\Services\AcceptanceLetterService;
use App\Services\CertificatePdfService;
use App\Services\SettingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Mockery;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use Tests\TestCase;
use ZipArchive;

/** Verifies acceptance letters, template management and the shared document settings. */
class AcceptanceLetterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Notification::fake();
    }

    /**
     * Verify the official draft includes only accepted members and that both document renderers
     * use the signer position saved by SDMK.
     *
     * @return void
     */
    public function test_automatic_draft_uses_official_template_and_only_accepted_members(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 5));
        $position = 'Kepala Bidang & <Uji>';
        $settings = array_fill_keys(array_keys(AcceptanceLetterService::CONTACT_FIELDS), 'Data Uji');
        $url = route('hr.settings.letters');
        $this->actingAs(User::factory()->intern()->create())
            ->put($url, $settings + ['letter_signer_position' => $position])
            ->assertForbidden();
        $this->actingAs(User::factory()->hrAdmin()->create());
        $this->put($url, $settings + ['letter_signer_position' => str_repeat('a', 256)])
            ->assertSessionHasErrors('letter_signer_position');
        $this->put($url, $settings + ['letter_signer_position' => $position])->assertSessionHasNoErrors();
        $this->get(route('hr.settings'))->assertOk()->assertSee($position);
        [$application, $rows] = $this->reviewGroup();
        $letter = $application->acceptanceLetter()->sole();
        $this->assertSame(LetterStatus::DRAFT, $letter->status);
        $this->assertNull($letter->number);
        $text = $this->draftText($letter);
        $this->assertStringNotContainsString('${', $text);
        foreach (['........', '5 Desember 2026', 'Ketua Program Studi', 'Mahasiswa/Siswa', 'S1 Informatika', 'SMA/SMK IPA',
            'Ketua & <Contoh> (NIM01)', 'Siswa Uji', 'Sub-bidang Data & <Informasi>', 'periode:', '1 Desember 2026', '20 Desember 2026', $position] as $expected) {
            $this->assertStringContainsString($expected, $text);
        }
        $this->assertStringNotContainsString('Anggota Ditolak', $text);

        Pdf::shouldReceive('loadView')->once()->with('certificates.pdf', Mockery::on(
            fn (array $data): bool => $data['signerPosition'] === $position,
        ))->andReturnSelf();
        Pdf::shouldReceive('setPaper')->once()->with('a4', 'landscape')->andReturnSelf();
        Pdf::shouldReceive('output')->once()->andReturn('%PDF-');
        $this->assertSame('%PDF-', app(CertificatePdfService::class)->renderPreview($application->placements()->firstOrFail()));

        $this->get(route('hr.acceptance-letters.draft', $letter))->assertDownload("Surat-Penerimaan-{$application->tracking_code}.docx");
        $this->actingAs(User::factory()->intern()->create())->get(route('hr.acceptance-letters.draft', $letter))->assertForbidden();
    }

    public function test_placement_changes_flag_draft_and_issued_files_and_replacement_is_audited(): void
    {
        $this->configureLetter();
        [$application, $rows] = $this->reviewGroup();
        $letter = $application->acceptanceLetter()->sole();
        $placement = $application->placements()->oldest('id')->firstOrFail();
        $firstDraft = $letter->draft_path;
        $updated = [...$rows[0], 'start_date' => $rows[1]['start_date']];
        $this->put(route('hr.placements.update', $placement), $updated)->assertSessionHasNoErrors();
        $this->assertTrue($letter->refresh()->is_draft_stale);
        $this->getJson(route('hr.acceptance-letters.data'))->assertOk()->assertSee('Draft perlu dibuat ulang');

        $this->post(route('hr.acceptance-letters.generate', $application))->assertSessionHasNoErrors();
        $this->assertFalse($letter->refresh()->is_draft_stale);
        $this->assertNotSame($firstDraft, $letter->draft_path);
        Storage::disk('local')->assertMissing($firstDraft);
        $this->assertStringNotContainsString('periode:', $this->draftText($letter));

        $this->post(route('hr.acceptance-letters.issue', $letter), $this->finalInput())->assertSessionHasNoErrors();
        $this->assertSame(LetterStatus::ISSUED, $letter->refresh()->status);
        $firstFinal = $letter->final_path;
        Notification::assertSentOnDemand(AcceptanceLetterIssuedNotification::class,
            fn ($notice, $channels, $recipient) => $recipient->routes['mail'] === $application->email);
        $this->put(route('hr.placements.update', $placement), $rows[0])->assertSessionHasNoErrors();
        $this->assertTrue($letter->refresh()->is_draft_stale);
        $this->assertSame($firstFinal, $letter->final_path);
        Storage::disk('local')->assertExists($firstFinal);
        $this->getJson(route('hr.acceptance-letters.data'))->assertOk()->assertSee('Surat final perlu diganti');
        $this->post(route('hr.acceptance-letters.generate', $application))->assertSessionHasErrors('letter');
        $this->post(route('hr.acceptance-letters.issue', $letter), $this->finalInput())->assertSessionHasErrors('reason');
        $this->post(route('hr.acceptance-letters.issue', $letter), $this->finalInput() + ['reason' => 'Tanggal penempatan berubah.'])->assertSessionHasNoErrors();
        $this->assertNotSame($firstFinal, $letter->refresh()->final_path);
        $this->assertFalse($letter->is_draft_stale);
        $this->assertDatabaseHas('audit_logs', ['action' => 'acceptance_letter_replaced', 'record_id' => $letter->id]);
    }

    /**
     * Check signed downloads and require ownership in a separate authenticated session.
     *
     * @return void
     */
    public function test_signed_public_download_and_participant_dashboard_only_expose_final_pdf(): void
    {
        $this->configureLetter();
        [$application] = $this->reviewGroup();
        $letter = $application->acceptanceLetter()->sole();
        $this->post(route('hr.acceptance-letters.issue', $letter), $this->finalInput())->assertSessionHasNoErrors();
        $filename = "Surat-Penerimaan-{$application->tracking_code}.pdf";
        $this->post(route('logout'));
        $this->get(route('acceptance-letters.public-download', $letter))->assertForbidden();
        $this->withSession(['captcha_answer' => 6])->post(route('status.submit'), [
            'tracking_code' => $application->tracking_code, 'captcha' => '9',
        ])->assertSessionHasErrors('captcha');
        $response = $this->withSession(['captcha_answer' => 6])->post(route('status.submit'), [
            'tracking_code' => $application->tracking_code, 'captcha' => '6',
        ])->assertOk()->assertSee('Lihat surat penerimaan')->assertSee('target="_blank" rel="noopener"', false)->assertDontSee('Ketua &amp;', false);
        preg_match('/href="([^"]*signature=[^"]*)"/', $response->getContent(), $link);
        $this->assertArrayHasKey(1, $link);
        $download = html_entity_decode($link[1]);
        $this->get($download)->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename='.$filename);
        $this->get(URL::temporarySignedRoute('acceptance-letters.public-download', now()->subMinute(), ['letter' => $letter->id]))->assertForbidden();

        $participant = $application->members()->where('is_leader', true)->sole()->intern->user;
        $this->actingAs($participant)->get(route('in.dashboard'))->assertOk()->assertSee('Lihat surat penerimaan')->assertSee('target="_blank" rel="noopener"', false);
        $this->get(route('in.acceptance-letters.final', $letter))->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename='.$filename);
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->intern()->create())->get(route('in.acceptance-letters.final', $letter))->assertForbidden();
        Storage::disk('local')->delete($letter->refresh()->final_path);
        $this->get($download)->assertNotFound()->assertSee('Berkas surat tidak ditemukan');
    }

    public function test_final_upload_requires_pdf_with_size_limit_and_unique_number(): void
    {
        $this->actingAs(User::factory()->hrAdmin()->create());
        $letter = AcceptanceLetter::factory()->create();
        AcceptanceLetter::factory()->issued()->create(['number' => '400.7/123/102.1/2026']);
        $this->post(route('hr.acceptance-letters.issue', $letter), $this->finalInput())->assertSessionHasErrors('number');
        $this->post(route('hr.acceptance-letters.issue', $letter), [
            ...$this->finalInput(), 'number' => 'TEST/1', 'final' => UploadedFile::fake()->create('surat.txt', 1, 'text/plain'),
        ])->assertSessionHasErrors('final');
        $this->post(route('hr.acceptance-letters.issue', $letter), [
            ...$this->finalInput(), 'number' => 'TEST/2', 'final' => UploadedFile::fake()->create('surat.pdf', 5121, 'application/pdf'),
        ])->assertSessionHasErrors('final');
        $this->assertSame(LetterStatus::DRAFT, $letter->refresh()->status);
    }

    public function test_template_validation_history_unknown_placeholders_and_restore(): void
    {
        $this->actingAs(User::factory()->hrAdmin()->create());
        $this->post(route('hr.letter-templates.store'), ['template' => $this->template(false)])->assertSessionHasErrors('template');
        $this->post(route('hr.letter-templates.store'), ['template' => $this->template(true)])
            ->assertSessionHasNoErrors()->assertSessionHas('unknown_placeholders', ['catatan_lokal']);
        $first = LetterTemplateVersion::query()->sole();
        $this->post(route('hr.letter-templates.store'), ['template' => $this->template(true)])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('letter_template_versions', 2);
        $this->configureLetter();
        [$application] = $this->reviewGroup();
        $letter = $application->acceptanceLetter()->sole();
        $this->assertSame(LetterTemplateVersion::query()->latest('id')->firstOrFail()->id, $letter->template_version);
        $this->assertStringContainsString('${catatan_lokal}', $this->draftText($letter));
        $this->delete(route('hr.letter-templates.restore'))->assertSessionHasNoErrors();
        $this->assertSame('', app(SettingService::class)->getString('letter_template_path'));
        Storage::disk('local')->assertExists($first->path);
        $this->get(route('hr.letter-templates.index'))->assertOk()->assertSee('Riwayat unggahan')->assertSee('catatan_lokal');
    }

    public function test_missing_settings_leave_application_available_for_manual_generation(): void
    {
        [$application] = $this->reviewGroup();
        $this->assertDatabaseCount('acceptance_letters', 0);
        $this->post(route('hr.acceptance-letters.generate', $application))->assertSessionHasErrors('letter');
        $this->get(route('hr.acceptance-letters.index'))->assertOk()->assertSee('Lengkapi pengaturan surat');
        $this->configureLetter();
        $this->post(route('hr.acceptance-letters.generate', $application))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('acceptance_letters', ['application_id' => $application->id, 'status' => 'draft']);
    }

    private function configureLetter(): void
    {
        app(SettingService::class)->setMany(array_fill_keys(array_keys(AcceptanceLetterService::CONTACT_FIELDS), 'Data Uji'));
    }

    private function reviewGroup(): array
    {
        $subdivision = Subdivision::factory()->create(['name' => 'Data & <Informasi>']);
        SubdivisionQuota::factory()->create([
            'subdivision_id' => $subdivision->id, 'quota' => 5,
        ]);
        $application = Application::factory()->create([
            'full_name' => 'Ketua & <Contoh>', 'student_number' => 'NIM01', 'major' => 'Informatika',
            'cover_letter_signer_position' => 'Ketua Program Studi', 'cover_letter_date' => '2026-11-25',
        ]);
        $leader = $application->members()->sole();
        $school = ApplicationMember::factory()->for($application)->create([
            'full_name' => 'Siswa Uji', 'education_level' => EducationLevel::HIGH_SCHOOL, 'major' => 'IPA',
        ]);
        $rejected = ApplicationMember::factory()->for($application)->create(['full_name' => 'Anggota Ditolak']);
        $row = [
            'subdivision_id' => $subdivision->id,
            'supervisor_id' => Supervisor::factory()->create(['subdivision_id' => $subdivision->id])->id,
            'attendance_location_id' => AttendanceLocation::factory()->create(['subdivision_id' => $subdivision->id])->id,
            'start_date' => '2026-12-01', 'end_date' => '2026-12-20',
        ];
        $second = [...$row, 'start_date' => '2026-12-03'];
        $this->actingAs(User::factory()->hrAdmin()->create())->post(route('hr.applications.accept', $application), [
            'members' => [
                $leader->id => ['accepted' => true, ...$row],
                $school->id => ['accepted' => true, ...$second],
                $rejected->id => ['accepted' => false, 'rejection_reason' => 'Dokumen belum lengkap.'],
            ],
        ])->assertSessionHasNoErrors();
        $this->assertSame(ApplicationStatus::ACCEPTED, $application->refresh()->status);

        return [$application, [$row, $second]];
    }

    private function finalInput(): array
    {
        return [
            'number' => '400.7/123/102.1/2026', 'letter_date' => '2026-12-05',
            'final' => UploadedFile::fake()->create('surat.pdf', 20, 'application/pdf'),
        ];
    }

    private function draftText(AcceptanceLetter $letter): string
    {
        $path = Storage::disk('local')->path($letter->draft_path);
        $this->assertNotEmpty(IOFactory::load($path)->getSections());
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path));
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        return html_entity_decode(strip_tags($xml), ENT_XML1, 'UTF-8');
    }

    private function template(bool $valid): UploadedFile
    {
        $word = new PhpWord;
        $section = $word->addSection();
        $section->addText('${catatan_lokal}');
        $row = $section->addTable()->addRow();
        foreach (['no', 'nama', $valid ? 'penempatan' : 'lokasi'] as $field) {
            $row->addCell()->addText('${'.$field.'}');
        }

        $path = tempnam(sys_get_temp_dir(), 'letter-test-');
        try {
            IOFactory::createWriter($word)->save($path);

            return UploadedFile::fake()->createWithContent('template.docx', file_get_contents($path));
        } finally {
            unlink($path);
        }
    }
}
