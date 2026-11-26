<?php

namespace App\Services;

use App\Enums\CertificateStatus;
use App\Enums\FinalReportStatus;
use App\Enums\UserRole;
use App\Models\Certificate;
use App\Models\CertificateSequence;
use App\Models\Placement;
use App\Models\User;
use App\Notifications\CertificateDecisionNotification;
use App\Notifications\CertificateRequestedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CertificateWorkflowService
{
    public function __construct(private readonly AttendanceSummaryService $attendance, private readonly SettingService $settings, private readonly CertificatePdfService $pdf) {}

    public function request(Placement $placement, User $actor): Certificate
    {
        $certificate = DB::transaction(function () use ($placement, $actor): Certificate {
            $placement = Placement::query()->with(['intern.user', 'evaluation', 'finalReports'])->lockForUpdate()->findOrFail($placement->id);
            $this->assertEligible($placement);
            if ($placement->certificate()->exists()) {
                throw ValidationException::withMessages(['certificate' => 'Sertifikat untuk penempatan ini sudah pernah diajukan.']);
            }

            return Certificate::query()->create(['placement_id' => $placement->id, 'status' => CertificateStatus::REQUESTED, 'requested_by' => $actor->id, 'requested_at' => now(), 'printed_name' => $placement->intern->user->name]);
        });
        Notification::send(User::query()->where('role', UserRole::EXECUTIVE)->where('is_active', true)->get(), new CertificateRequestedNotification($certificate));

        return $certificate;
    }

    public function decide(Certificate $certificate, User $actor, bool $approve, ?string $reason = null): Certificate
    {
        return DB::transaction(function () use ($certificate, $actor, $approve, $reason): Certificate {
            $certificate = Certificate::query()->with('placement.intern.user')->lockForUpdate()->findOrFail($certificate->id);
            if ($certificate->status !== CertificateStatus::REQUESTED) {
                throw ValidationException::withMessages(['certificate' => 'Pengajuan sertifikat sudah diproses.']);
            }
            if (! $approve) {
                $certificate->update(['status' => CertificateStatus::REJECTED, 'rejection_reason' => $reason]);
            } else {
                $placement = Placement::query()->with(['subdivision.division', 'intern.user', 'evaluation', 'finalReports'])->lockForUpdate()->findOrFail($certificate->placement_id);
                $this->assertEligible($placement);
                $year = (int) now()->year;
                DB::table('certificate_sequences')->insertOrIgnore(['year' => $year, 'last_number' => 0]);
                $sequence = CertificateSequence::query()->whereKey($year)->lockForUpdate()->firstOrFail();
                $next = $sequence->last_number + 1;
                $sequence->update(['last_number' => $next]);
                $certificate->fill(['number' => sprintf('SERT/DINKES/%d/%04d', $year, $next), 'verification_code' => (string) Str::ulid(), 'approved_by' => $actor->id, 'approved_at' => now(), 'issued_at' => now(), 'status' => CertificateStatus::ISSUED]);
                $certificate->save();
                $path = 'certificates/'.$certificate->verification_code.'.pdf';
                if (! Storage::disk('local')->put($path, $this->pdf->render($certificate))) {
                    throw new \RuntimeException('PDF sertifikat gagal disimpan.');
                }
                $certificate->update(['file_path' => $path]);
                $placement->update(['status' => 'completed']);
            }
            DB::afterCommit(fn () => $certificate->placement?->intern?->user?->notify(new CertificateDecisionNotification($certificate)));

            return $certificate->fresh(['placement.intern.user']);
        });
    }

    public function revoke(Certificate $certificate, string $reason): Certificate
    {
        if ($certificate->status !== CertificateStatus::ISSUED) {
            throw ValidationException::withMessages(['certificate' => 'Hanya sertifikat terbit yang dapat dicabut.']);
        }
        $certificate->update(['status' => CertificateStatus::REVOKED, 'revoked_at' => now(), 'revocation_reason' => $reason]);

        return $certificate;
    }

    private function assertEligible(Placement $placement): void
    {
        $latest = $placement->finalReports->sortByDesc('version')->first();
        $summary = $this->attendance->forPlacements(collect([$placement]))->get($placement->id);
        if ($placement->evaluation?->locked_at === null || $latest?->status !== FinalReportStatus::APPROVED || ($summary['percentage'] ?? 0) < $this->settings->getFloat('min_attendance_percent', 0)) {
            throw ValidationException::withMessages(['certificate' => 'Syarat sertifikat belum terpenuhi: penilaian terkunci, laporan disetujui, dan ambang kehadiran wajib tercapai.']);
        }
    }
}
