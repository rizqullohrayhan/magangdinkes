<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\EducationLevel;
use App\Enums\InstitutionType;
use App\Enums\LetterStatus;
use App\Enums\PlacementStatus;
use App\Models\AcceptanceLetter;
use App\Models\Application;
use App\Models\ApplicationMember;
use App\Notifications\AcceptanceLetterIssuedNotification;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpWord\Settings;
use RuntimeException;
use Throwable;

/**
 * Drafts and releases group acceptance letters for SDMK, using versioned templates, private storage
 * and AuditLogger.
 */
class AcceptanceLetterService
{
    public const CONTACT_FIELDS = [
        'letter_signer_position' => 'Jabatan penanda tangan',
        'letter_signer_name' => 'Nama penanda tangan',
        'letter_signer_rank' => 'Pangkat penanda tangan',
        'letter_signer_nip' => 'NIP penanda tangan',
        'letter_contact_name' => 'Nama narahubung',
        'letter_contact_phone' => 'Telepon narahubung',
    ];

    /**
     * Bind template resolution, signer settings and audit logging for letter generation.
     *
     * @param SettingService $settings Source of persisted workflow settings.
     * @param LetterTemplateService $templates Source of the active acceptance letter template and version.
     * @param AuditLogger $audit Audit writer for attributable domain operations.
     */
    public function __construct(
        private readonly SettingService $settings,
        private readonly LetterTemplateService $templates,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * List display labels for required signer and contact settings whose values are blank after trimming.
     *
     * @return list<string>
     */
    public function missingSettings(): array
    {
        return array_values(array_filter(self::CONTACT_FIELDS, /** Find required signer and contact settings whose values are blank. */ fn ($label, $key) => trim($this->settings->getString($key)) === '', ARRAY_FILTER_USE_BOTH));
    }

    /**
     * Lock the application and return an existing letter on ordinary generation. Regeneration is blocked
     * after issuance. Render a private DOCX for accepted members with non-cancelled placements, requiring
     * signer and contact settings and using the configured signer position when provided. Use the earliest
     * start and latest end, adding each member's dates when
     * placements differ. Enable PHPWord output escaping, persist and audit the draft, remove its previous
     * file after commit and delete any orphaned new file on error.
     *
     * @param int $applicationId Primary key of the application that owns the letter.
     * @param int|null $actor User who initiates the operation and is recorded as its actor.
     * @param bool $regenerate Whether to replace an existing draft.
     * @return AcceptanceLetter
     * @throws ValidationException If the requested operation fails the business rules above.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     * @throws \RuntimeException If the document or image cannot be saved or encoded.
     */
    public function generate(int $applicationId, ?int $actor, bool $regenerate = false): AcceptanceLetter
    {
        $path = null;
        try {
            return DB::transaction(/** Serialize draft generation against changes to the application. */ function () use ($applicationId, $actor, $regenerate, &$path): AcceptanceLetter {
                $application = Application::query()->lockForUpdate()->findOrFail($applicationId);
                $letter = $application->acceptanceLetter()->first();
                if ($letter && ! $regenerate) {
                    return $letter;
                }
                if ($letter?->status === LetterStatus::ISSUED) {
                    throw ValidationException::withMessages(['letter' => 'Draft surat yang sudah terbit tidak dapat dibuat ulang.']);
                }

                $application->load(['members' => /** Load accepted members with their placement hierarchy in member order. */ fn ($query) => $query
                    ->where('status', ApplicationStatus::ACCEPTED)->orderBy('id')->with('placement.subdivision.division')]);
                $members = $application->members->filter(/** Exclude members without a valid placement. */ fn (ApplicationMember $member) => $member->placement
                    && $member->placement->status !== PlacementStatus::CANCELLED)->values();
                if ($application->status !== ApplicationStatus::ACCEPTED || $members->isEmpty()) {
                    throw ValidationException::withMessages(['letter' => 'Surat memerlukan anggota diterima dengan penempatan yang berlaku.']);
                }

                if ($missing = $this->missingSettings()) {
                    throw ValidationException::withMessages(['letter' => 'Lengkapi pengaturan surat: '.implode(', ', $missing).'.']);
                }

                Settings::setOutputEscapingEnabled(true);
                [$processor, $version] = $this->templates->processor();
                $now = now();
                $dates = $members->map(/** Collect placements for the overall letter period. */ fn (ApplicationMember $member) => $member->placement);
                $levels = $members->map(/** Collect accepted members' education levels. */ fn (ApplicationMember $member) => $member->education_level);
                $groups = $levels->map(/** Group levels into school and higher education designations. */ fn (EducationLevel $level) => match ($level) {
                    EducationLevel::HIGH_SCHOOL => InstitutionType::SCHOOL,
                    default => InstitutionType::UNIVERSITY,
                })->unique()->values();
                $designation = $groups->count() > 1 ? 'Mahasiswa/Siswa' : ($groups->first() === InstitutionType::SCHOOL ? 'Siswa' : 'Mahasiswa');
                $processor->setValues([
                    'nomor_urut' => '........',
                    'tahun' => $now->format('Y'),
                    'tanggal_surat' => $this->date($now),
                    'jabatan_penanda_tangan' => $application->cover_letter_signer_position ?? '',
                    'universitas' => $application->institution_name,
                    'kota_universitas' => $application->cover_letter_place ?? '',
                    'nomor_surat_kampus' => $application->cover_letter_number ?? '',
                    'tanggal_surat_kampus' => $application->cover_letter_date ? $this->date($application->cover_letter_date) : '',
                    'sebutan_peserta' => $designation,
                    'jenjang_program_studi' => $members->map(/** Format unique education and program text. */ fn (ApplicationMember $member) => $this->program($member))->unique()->implode(', '),
                    'tanggal_mulai' => $this->date($dates->min('start_date')),
                    'tanggal_selesai' => $this->date($dates->max('end_date')),
                    'nama_kontak' => $this->settings->getString('letter_contact_name'),
                    'telp_kontak' => $this->settings->getString('letter_contact_phone'),
                    'jabatan' => $this->settings->getString('letter_signer_position'),
                    'nama_kepala' => $this->settings->getString('letter_signer_name'),
                    'pangkat' => $this->settings->getString('letter_signer_rank'),
                    'nip' => $this->settings->getString('letter_signer_nip'),
                ]);
                $differentPeriods = $dates->map(/** Compare placement date pairs to decide whether to show per-member periods. */ fn ($placement) => $placement->start_date->toDateString().'/'.$placement->end_date->toDateString())->unique()->count() > 1;
                $processor->cloneRowAndSetValues('no', $members->map(/** Build the repeatable member row including the placement period when needed. */ function (ApplicationMember $member, int $index) use ($differentPeriods): array {
                    $placement = $member->placement;
                    $description = 'Sub-bidang '.$placement->subdivision->name.', Bidang '.$placement->subdivision->division->name;
                    if ($differentPeriods) {
                        $description .= ' (periode: '.$this->date($placement->start_date, 'D MMM YYYY').' – '.$this->date($placement->end_date, 'D MMM YYYY').')';
                    }

                    return ['no' => (string) ($index + 1), 'nama' => $member->full_name.($member->student_number ? ' ('.$member->student_number.')' : ''), 'penempatan' => $description];
                })->all());

                $path = 'acceptance-letters/drafts/'.Str::uuid().'.docx';
                $target = Storage::disk('local')->path($path);
                Storage::disk('local')->makeDirectory(dirname($path));
                $processor->saveAs($target);
                if (! is_file($target) || filesize($target) === 0) {
                    throw new RuntimeException('Unable to save the generated draft.');
                }
                $previous = $letter?->draft_path;
                $letter = $application->acceptanceLetter()->updateOrCreate([], [
                    'status' => LetterStatus::DRAFT, 'draft_path' => $path, 'is_draft_stale' => false,
                    'template_version' => $version, 'generated_by' => $actor, 'generated_at' => $now,
                ]);
                $this->audit->log($previous ? 'acceptance_letter_regenerated' : 'acceptance_letter_generated',
                    'acceptance_letters', $letter->id, null, ['template_version' => $version], $actor);
                if ($previous !== null) {
                    DB::afterCommit(/** Delete the superseded draft only after the new path commits. */ fn () => Storage::disk('local')->delete($previous));
                }

                return $letter;
            });
        } catch (Throwable $error) {
            if ($path && ! AcceptanceLetter::query()->where('draft_path', $path)->exists()) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }
    }

    /**
     * Store the signed PDF privately, lock the application and issue or replace its letter. Replacement
     * requires a reason. Save SDMK's number and date, clear the stale flag and audit the operation.
     * Delete the previous PDF and notify the leader after commit. Delete an unreferenced upload on
     * failure and translate duplicate numbers.
     *
     * @param AcceptanceLetter $letter Acceptance letter selected for publishing or replacement.
     * @param array $data SDMK-provided number, letter_date and the replacement reason when required.
     * @param UploadedFile $file Validated upload offered to the workflow.
     * @param int $actor User who initiates the operation and is recorded as its actor.
     * @return void
     * @throws ValidationException If the requested operation fails the business rules above.
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException If a required record can no longer be resolved in scope.
     */
    public function issue(AcceptanceLetter $letter, array $data, UploadedFile $file, int $actor): void
    {
        $path = $file->store('acceptance-letters/final', 'local');
        if ($path === false) {
            throw ValidationException::withMessages(['final' => 'Berkas PDF gagal disimpan.']);
        }

        try {
            DB::transaction(/** Serialize signed letter issuance and replacement. */ function () use ($letter, $data, $actor, $path): void {
                $application = Application::query()->lockForUpdate()->findOrFail($letter->application_id);
                $letter = $application->acceptanceLetter()->firstOrFail();
                $replacing = $letter->status === LetterStatus::ISSUED;
                if ($replacing && blank($data['reason'] ?? null)) {
                    throw ValidationException::withMessages(['reason' => 'Alasan penggantian surat wajib diisi.']);
                }
                $old = $letter->only(['number', 'letter_date', 'final_path', 'is_draft_stale']);
                $letter->update([
                    'status' => LetterStatus::ISSUED, 'number' => $data['number'], 'letter_date' => $data['letter_date'],
                    'final_path' => $path, 'issued_by' => $actor, 'issued_at' => now(), 'is_draft_stale' => false,
                ]);
                $this->audit->log($replacing ? 'acceptance_letter_replaced' : 'acceptance_letter_issued', 'acceptance_letters',
                    $letter->id, $old, $letter->only(['number', 'letter_date', 'final_path']) + ['reason' => $data['reason'] ?? null], $actor);

                DB::afterCommit(/** Delete the superseded signed letter and notify the leader after commit. */ function () use ($application, $old): void {
                    if ($old['final_path']) {
                        Storage::disk('local')->delete($old['final_path']);
                    }
                    $recipient = $application->intern_id
                        ? $application->intern()->first()?->user
                        : Notification::route('mail', $application->email);
                    $recipient?->notify(new AcceptanceLetterIssuedNotification($application->tracking_code));
                });
            });
        } catch (Throwable $error) {
            if (! AcceptanceLetter::query()->where('final_path', $path)->exists()) {
                Storage::disk('local')->delete($path);
            }
            if ($error instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['number' => 'Nomor surat sudah digunakan.']);
            }
            throw $error;
        }
    }

    /**
     * Format a copy of the date with Indonesian locale for the letter.
     *
     * @param CarbonInterface $date Date to format without changing the original object.
     * @param string $format Carbon ISO formatting pattern.
     * @return string
     */
    private function date(CarbonInterface $date, string $format = 'D MMMM YYYY'): string
    {
        return $date->copy()->locale('id')->isoFormat($format);
    }

    /**
     * Combine education level and major, abbreviating S1–S3 and extracting a leading D1–D4 from diploma
     * majors.
     *
     * @param ApplicationMember $member Application member to render or update.
     * @return string
     */
    private function program(ApplicationMember $member): string
    {
        $level = $member->education_level->label();
        if (preg_match('/\((S[123])\)$/', $level, $matches)) {
            $level = $matches[1];
        }
        $major = $member->major;
        if ($member->education_level === EducationLevel::DIPLOMA && preg_match('/^D\s*([1-4])\b[\s-]*/i', $major, $matches)) {
            $level = 'D'.$matches[1];
            $major = substr($major, strlen($matches[0]));
        }

        return trim($level.' '.$major);
    }
}
