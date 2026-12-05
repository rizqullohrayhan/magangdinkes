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

class AcceptanceLetterService
{
    public const CONTACT_FIELDS = [
        'letter_signer_name' => 'Nama penanda tangan',
        'letter_signer_rank' => 'Pangkat penanda tangan',
        'letter_signer_nip' => 'NIP penanda tangan',
        'letter_contact_name' => 'Nama narahubung',
        'letter_contact_phone' => 'Telepon narahubung',
    ];

    public function __construct(
        private readonly SettingService $settings,
        private readonly LetterTemplateService $templates,
        private readonly AuditLogger $audit,
    ) {}

    public function missingSettings(): array
    {
        return array_values(array_filter(self::CONTACT_FIELDS, fn ($label, $key) => trim($this->settings->getString($key)) === '', ARRAY_FILTER_USE_BOTH));
    }

    public function generate(int $applicationId, ?int $actor, bool $regenerate = false): AcceptanceLetter
    {
        $path = null;
        try {
            return DB::transaction(function () use ($applicationId, $actor, $regenerate, &$path): AcceptanceLetter {
                $application = Application::query()->lockForUpdate()->findOrFail($applicationId);
                $letter = $application->acceptanceLetter()->first();
                if ($letter && ! $regenerate) {
                    return $letter;
                }
                if ($letter?->status === LetterStatus::ISSUED) {
                    throw ValidationException::withMessages(['letter' => 'Draft surat yang sudah terbit tidak dapat dibuat ulang.']);
                }

                $application->load(['members' => fn ($query) => $query
                    ->where('status', ApplicationStatus::ACCEPTED)->orderBy('id')->with('placement.subdivision.division')]);
                $members = $application->members->filter(fn (ApplicationMember $member) => $member->placement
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
                $dates = $members->map(fn (ApplicationMember $member) => $member->placement);
                $levels = $members->map(fn (ApplicationMember $member) => $member->education_level);
                $groups = $levels->map(fn (EducationLevel $level) => match ($level) {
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
                    'jenjang_program_studi' => $members->map(fn (ApplicationMember $member) => $this->program($member))->unique()->implode(', '),
                    'tanggal_mulai' => $this->date($dates->min('start_date')),
                    'tanggal_selesai' => $this->date($dates->max('end_date')),
                    'nama_kontak' => $this->settings->getString('letter_contact_name'),
                    'telp_kontak' => $this->settings->getString('letter_contact_phone'),
                    'nama_kepala' => $this->settings->getString('letter_signer_name'),
                    'pangkat' => $this->settings->getString('letter_signer_rank'),
                    'nip' => $this->settings->getString('letter_signer_nip'),
                ]);
                $differentPeriods = $dates->map(fn ($placement) => $placement->start_date->toDateString().'/'.$placement->end_date->toDateString())->unique()->count() > 1;
                $processor->cloneRowAndSetValues('no', $members->map(function (ApplicationMember $member, int $index) use ($differentPeriods): array {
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
                    DB::afterCommit(fn () => Storage::disk('local')->delete($previous));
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

    public function issue(AcceptanceLetter $letter, array $data, UploadedFile $file, int $actor): void
    {
        $path = $file->store('acceptance-letters/final', 'local');
        if ($path === false) {
            throw ValidationException::withMessages(['final' => 'Berkas PDF gagal disimpan.']);
        }

        try {
            DB::transaction(function () use ($letter, $data, $actor, $path): void {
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

                DB::afterCommit(function () use ($application, $old): void {
                    if ($old['final_path']) {
                        Storage::disk('local')->delete($old['final_path']);
                    }
                    Notification::route('mail', $application->email)->notify(new AcceptanceLetterIssuedNotification($application->tracking_code));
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

    private function date(CarbonInterface $date, string $format = 'D MMMM YYYY'): string
    {
        return $date->copy()->locale('id')->isoFormat($format);
    }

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
