<?php

namespace App\Services;

use App\Enums\CertificateStatus;
use App\Enums\FinalReportStatus;
use App\Enums\PlacementStatus;
use App\Models\Certificate;
use App\Models\CertificateDraftRequest;
use App\Models\Placement;
use App\Models\User;
use App\Notifications\CertificateIssuedNotification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class CertificateWorkflowService
{
    public function __construct(
        private readonly AttendanceSummaryService $attendance,
        private readonly SettingService $settings,
        private readonly CertificatePdfService $pdf,
        private readonly AuditLogger $audit,
    ) {}

    public function createDraft(Placement $placement, User $actor, bool $regenerate = false, ?int $requestId = null): Certificate
    {
        $path = null;
        try {
            return DB::transaction(function () use ($placement, $actor, $regenerate, $requestId, &$path): Certificate {
                $placement = Placement::query()->with(['intern.user', 'subdivision.division', 'evaluation', 'finalReports'])
                    ->lockForUpdate()->findOrFail($placement->id);
                $queued = $placement->certificateDraftRequest()->first();
                if ($queued && $queued->error === null && $queued->id !== $requestId) {
                    throw ValidationException::withMessages(['certificate' => 'Draft sertifikat ini sedang diproses.']);
                }

                $certificate = $placement->certificate()->first();
                $status = $certificate?->status;
                if ($regenerate ? $status !== CertificateStatus::Draft : ($status !== null && $status !== CertificateStatus::REJECTED)) {
                    throw ValidationException::withMessages(['certificate' => 'Penempatan ini sudah memiliki sertifikat atau draft tidak dapat dibuat ulang.']);
                }
                if (! $regenerate) {
                    $this->assertEligible($placement);
                }

                $previous = $certificate?->draft_path;
                $certificate ??= $placement->certificate()->make();
                $certificate->fill([
                    'status' => CertificateStatus::Draft,
                    'verification_code' => $certificate->verification_code ?: (string) Str::ulid(),
                    'printed_name' => $regenerate ? ($certificate->printed_name ?: $placement->intern->user->name) : $placement->intern->user->name,
                ]);
                $certificate->setRelation('placement', $placement);
                $path = 'certificates/drafts/'.Str::uuid().'.pdf';
                try {
                    $pdf = $this->pdf->render($certificate);
                    if (! str_starts_with($pdf, '%PDF-') || ! Storage::disk('local')->put($path, $pdf)) {
                        throw new RuntimeException('Unable to store the draft PDF.');
                    }
                } catch (Throwable $error) {
                    report($error);
                    throw ValidationException::withMessages(['certificate' => 'Draft PDF gagal dibuat atau disimpan. Silakan coba lagi.']);
                }
                $certificate->draft_path = $path;
                $certificate->save();
                $this->audit->log($regenerate ? 'certificate_draft_regenerated' : 'certificate_draft_created',
                    'certificates', $certificate->id, ['draft_path' => $previous], ['draft_path' => $path], $actor->id);
                $queued?->delete();
                if ($previous) {
                    DB::afterCommit(fn () => Storage::disk('local')->delete($previous));
                }

                return $certificate;
            });
        } catch (Throwable $error) {
            if ($path && ! Certificate::query()->where('draft_path', $path)->exists()) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }
    }

    public function issue(Certificate $certificate, array $data, UploadedFile $file, User $actor): void
    {
        $path = $file->store('certificates/final', 'local');
        if ($path === false) {
            throw ValidationException::withMessages(['final' => 'PDF final gagal disimpan.']);
        }

        try {
            DB::transaction(function () use ($certificate, $data, $actor, $path): void {
                $placement = Placement::query()->with(['evaluation', 'finalReports', 'intern.user'])->lockForUpdate()->findOrFail($certificate->placement_id);
                $certificate = $placement->certificate()->firstOrFail();
                $replacing = $certificate->status === CertificateStatus::ISSUED;
                if ($replacing && blank($data['reason'] ?? null)) {
                    throw ValidationException::withMessages(['reason' => 'Alasan penggantian sertifikat wajib diisi.']);
                }
                if (! $replacing) {
                    if ($certificate->status !== CertificateStatus::Draft || ! $certificate->draft_path || ! Storage::disk('local')->exists($certificate->draft_path)) {
                        throw ValidationException::withMessages(['certificate' => 'Buat draft PDF sebelum menerbitkan sertifikat.']);
                    }
                    $this->assertEligible($placement);
                }
                $old = $certificate->only(['file_path', 'status', 'number', 'issue_date']);
                $certificate->update([
                    'status' => CertificateStatus::ISSUED, 'number' => $data['number'],
                    'issue_date' => $data['issue_date'], 'issued_at' => now(), 'issued_by' => $actor->id, 'file_path' => $path,
                ]);
                $placement->update(['status' => PlacementStatus::COMPLETED]);
                $this->audit->log($replacing ? 'certificate_final_replaced' : 'certificate_issued',
                    'certificates', $certificate->id, $old, $certificate->only(['file_path', 'status', 'number', 'issue_date']) + ['reason' => $data['reason'] ?? null], $actor->id);
                DB::afterCommit(function () use ($placement, $certificate, $old): void {
                    if ($old['file_path']) {
                        Storage::disk('local')->delete($old['file_path']);
                    }
                    $placement->intern?->user?->notify(new CertificateIssuedNotification($certificate->id, $certificate->number));
                });
            });
        } catch (Throwable $error) {
            if (! Certificate::query()->where('file_path', $path)->exists()) {
                Storage::disk('local')->delete($path);
            }
            if ($error instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['number' => 'Nomor sertifikat sudah digunakan.']);
            }
            throw $error;
        }
    }

    public function revoke(Certificate $certificate, string $reason, User $actor): void
    {
        DB::transaction(function () use ($certificate, $reason, $actor): void {
            Placement::query()->lockForUpdate()->findOrFail($certificate->placement_id);
            $certificate->refresh();
            if ($certificate->status !== CertificateStatus::ISSUED) {
                throw ValidationException::withMessages(['certificate' => 'Hanya sertifikat terbit yang dapat dicabut.']);
            }
            $certificate->update(['status' => CertificateStatus::REVOKED, 'revoked_at' => now(), 'revocation_reason' => $reason]);
            $this->audit->log('certificate_revoked', 'certificates', $certificate->id,
                ['status' => CertificateStatus::ISSUED], ['status' => CertificateStatus::REVOKED, 'reason' => $reason], $actor->id);
        });
    }

    private function assertEligible(Placement $placement): void
    {
        $latest = $placement->finalReports->sortByDesc('version')->first();
        if (config('final_reports.require_final_products', false) && ! $placement->finalReportProducts()->exists()) {
            throw ValidationException::withMessages(['certificate' => 'Tambahkan minimal satu hasil produk untuk memenuhi syarat sertifikat.']);
        }

        $summary = $this->attendance->forPlacements(collect([$placement]))->get($placement->id);
        if ($placement->status === PlacementStatus::CANCELLED || $placement->evaluation?->locked_at === null
            || $latest?->status !== FinalReportStatus::APPROVED
            || ($summary['percentage'] ?? 0) < $this->settings->getFloat('min_attendance_percent', 80)) {
            throw ValidationException::withMessages([
                'certificate' => 'Syarat sertifikat belum terpenuhi. Penempatan harus berlaku, penilaian terkunci, laporan disetujui, dan kehadiran mencapai ambang.',
            ]);
        }
    }
}
