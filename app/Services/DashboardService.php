<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\ApprovalStatus;
use App\Enums\AttendanceStatus;
use App\Enums\CertificateStatus;
use App\Enums\LetterStatus;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\AcceptanceLetter;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\Certificate;
use App\Models\Division;
use App\Models\LeaveRequest;
use App\Models\Placement;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Assembles role-specific dashboard cards and supporting views for SDMK, supervisors, interns and
 * executives.
 */
class DashboardService
{
    /**
     * Build the role-specific hero and metrics, attach division quotas for executives and intern data
     * including an issued acceptance letter for accepted members.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @return array{
     *     role: string,
     *     hero: array<int, string>,
     *     stats: array<int, array{0: string, 1: string, 2: string|int, 3: string, 4: string}>,
     *     divisionQuotas: array<int, array{name: string, quota: int, filled: int}>
     * }
     */
    public function forUser(User $user): array
    {
        $role = $user->role;
        $internSummary = $role === UserRole::INTERN ? $this->internSummary($user) : null;
        $divisionQuotas = in_array($role, [UserRole::HR_ADMIN, UserRole::EXECUTIVE], true) ? $this->divisionQuotas() : [];

        return [
            'role' => $role->value,
            'hero' => $this->hero($user, $role),
            'stats' => match ($role) {
                UserRole::HR_ADMIN => $this->hrStats($divisionQuotas),
                UserRole::SUPERVISOR => $this->supervisorStats($user),
                UserRole::INTERN => $this->internStats($user),
                UserRole::EXECUTIVE => $this->executiveStats($divisionQuotas),
            },
            'divisionQuotas' => $divisionQuotas,
            'internSummary' => $internSummary,
            'acceptanceLetters' => $role === UserRole::INTERN && $user->intern
                ? AcceptanceLetter::query()->where('status', LetterStatus::ISSUED)
                    ->whereHas('application.members', /** Require acceptance letter membership belonging to the current intern. */ fn ($member) => $member->where('intern_id', $user->intern->id)
                        ->where('status', ApplicationStatus::ACCEPTED))
                    ->with('application:id,tracking_code')->latest('issued_at')->get()
                : collect(),
        ];
    }

    /**
     * Return dashboard headings and introductory text for the user's role.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @param UserRole $role Role used to select dashboard copy.
     * @return array<int, string>
     */
    private function hero(User $user, UserRole $role): array
    {
        return match ($role) {
            UserRole::HR_ADMIN => ['Panel SDMK', 'Kelola Magang ', 'Dinkes Jatim', 'Verifikasi pengajuan, atur penempatan, dan pantau kuota bidang.'],
            UserRole::SUPERVISOR => ['Panel '.__('terms.supervisor'), 'Bimbing Peserta ', 'Lebih Terarah', 'Validasi presensi dan log, kelola project, lalu beri penilaian.'],
            UserRole::INTERN => ['Panel Peserta', 'Selamat Datang, ', explode(' ', $user->name)[0], 'Lakukan presensi, catat aktivitas, dan pantau tugas magang Anda.'],
            UserRole::EXECUTIVE => ['Panel Pimpinan', 'Ringkasan ', 'Magang', 'Pantau ringkasan program, kehadiran, dan sertifikat peserta.'],
        };
    }

    /**
     * Aggregate SDMK application, placement and annual issued-certificate dashboard metrics.
     *
     * @param array<int, array{name: string, quota: int, filled: int}> $divisionQuotas Today's usage and capacity by division.
     * @return array<int, array{0: string, 1: string, 2: string|int, 3: string, 4: string}>
     */
    private function hrStats(array $divisionQuotas): array
    {
        $totalQuota = array_sum(array_column($divisionQuotas, 'quota'));
        $occupiedToday = array_sum(array_column($divisionQuotas, 'filled'));
        $activePlacements = Placement::query()->active()->count();
        $divisionCount = Division::query()->active()->count();
        $pendingApplications = Application::query()->submitted()->count();
        $issuedCertificates = Certificate::query()->whereHas('placement', fn ($q) => $q->countable())
            ->issued()
            ->whereYear('issued_at', now()->year)
            ->count();

        return [
            ['🏢', 'Kuota vs Terisi', "{$occupiedToday} / {$totalQuota}", "{$divisionCount} bidang", 'blue'],
            ['📥', 'Pengajuan Menunggu', $pendingApplications, 'perlu verifikasi', 'orange'],
            ['👥', 'Peserta Aktif', $activePlacements, 'periode berjalan', 'green'],
            ['🎓', 'Sertifikat Terbit', $issuedCertificates, 'tahun ini', 'purple'],
        ];
    }

    /**
     * Count current placements and pending attendance, correction, leave, activity and task work for the
     * assigned supervisor.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @return array<int, array{0: string, 1: string, 2: string|int, 3: string, 4: string}>
     */
    private function supervisorStats(User $user): array
    {
        $supervisorId = $user->supervisor?->id;

        if ($supervisorId === null) {
            return [
                ['👥', 'Peserta Bimbingan', 0, 'aktif', 'blue'],
                ['✅', 'Perlu Persetujuan', 0, 'presensi & izin', 'orange'],
                ['📝', 'Log Menunggu', 0, 'validasi', 'purple'],
                ['📌', 'Tugas Review', 0, 'menunggu cek', 'green'],
            ];
        }

        $activeInterns = Placement::query()->active()->forSupervisor($supervisorId)->count();
        $activePlacementIds = Placement::query()->active()->forSupervisor($supervisorId)->select('id');

        $pendingOutsideRadius = Attendance::query()
            ->outsideRadius()
            ->pendingApproval()
            ->whereIn('placement_id', $activePlacementIds)
            ->count();

        $pendingCorrections = AttendanceCorrection::query()
            ->pending()
            ->whereHas('attendance', /** Scope pending correction metrics to the supervisor's placements. */ fn ($q) => $q->whereIn('placement_id', $activePlacementIds))
            ->count();

        $pendingLeaves = LeaveRequest::query()
            ->pending()
            ->whereIn('placement_id', $activePlacementIds)
            ->count();

        $pendingLogs = ActivityLog::query()
            ->pendingValidation()
            ->whereIn('placement_id', $activePlacementIds)
            ->count();

        $reviewTasks = Task::query()
            ->status(TaskStatus::REVIEW)
            ->whereIn('assigned_to', $activePlacementIds)
            ->count();

        return [
            ['👥', 'Peserta Bimbingan', $activeInterns, 'aktif', 'blue'],
            ['✅', 'Perlu Persetujuan', $pendingOutsideRadius + $pendingCorrections + $pendingLeaves, 'presensi & izin', 'orange'],
            ['📝', 'Log Menunggu', $pendingLogs, 'validasi', 'purple'],
            ['📌', 'Tugas Review', $reviewTasks, 'menunggu cek', 'green'],
        ];
    }

    /**
     * Build active placement metrics for the intern, including valid attendance, activity logs and open
     * tasks.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @return array<int, array{0: string, 1: string, 2: string|int, 3: string, 4: string}>
     */
    private function internStats(User $user): array
    {
        $placement = $user->intern?->placements()->active()->latest('start_date')->latest('id')->first();

        if ($placement === null) {
            return [
                ['📅', 'Kehadiran', '0%', 'belum ada penempatan', 'green'],
                ['⏱️', 'Jam Masuk', '—', 'hari ini', 'blue'],
                ['📝', 'Log Bulan Ini', 0, '0 menunggu validasi', 'purple'],
                ['📌', 'Tugas Aktif', 0, '0 jatuh tempo minggu ini', 'orange'],
            ];
        }

        $totalAttendances = $placement->attendances()->count();
        $validAttendances = $placement->attendances()
            ->where(/** Group qualifying attendance states for the intern. */ function ($q): void {
                $q->whereIn('status', [AttendanceStatus::PRESENT, AttendanceStatus::LATE])
                    ->orWhere(/** Count an outside-radius record only when approved. */ function ($q2): void {
                        $q2->where('status', AttendanceStatus::OUTSIDERADIUS)
                            ->where('approval_status', ApprovalStatus::APPROVED);
                    });
            })
            ->count();

        $attendancePct = $totalAttendances > 0
            ? (int) round(($validAttendances / $totalAttendances) * 100)
            : 0;

        $todayAttendance = $placement->attendances()->forDate(now())->first();
        $checkInTime = $todayAttendance?->check_in_at?->format('H:i') ?? '—';

        $monthlyLogs = $placement->activityLogs()
            ->whereMonth('date', now()->month)
            ->whereYear('date', now()->year)
            ->count();

        $pendingLogs = $placement->activityLogs()
            ->pendingValidation()
            ->count();

        $activeTasks = $placement->tasks()
            ->where('status', '!=', TaskStatus::DONE)
            ->count();

        $dueSoonTasks = $placement->tasks()
            ->dueSoon(7)
            ->count();

        return [
            ['📅', 'Kehadiran', "{$attendancePct}%", "{$validAttendances} dari {$totalAttendances} hari", 'green'],
            ['⏱️', 'Jam Masuk', $checkInTime, 'hari ini', 'blue'],
            ['📝', 'Log Bulan Ini', $monthlyLogs, "{$pendingLogs} menunggu validasi", 'purple'],
            ['📌', 'Tugas Aktif', $activeTasks, "{$dueSoonTasks} jatuh tempo minggu ini", 'orange'],
        ];
    }

    /**
     * Return the current intern placement, attendance and leave counts, derived percentage and upcoming
     * tasks. Return zero counts with an empty list if there is no active placement.
     *
     * @param User $user Authenticated account relevant to the operation.
     * @return array{placement: ?Placement, attendance: array<string, int>, percentage: int, upcomingTasks: Collection}
     */
    private function internSummary(User $user): array
    {
        $placement = $user->intern?->placements()->active()->with('subdivision.division')->latest('start_date')->latest('id')->first();
        if ($placement === null) {
            return ['placement' => null, 'attendance' => ['present' => 0, 'late' => 0, 'permission' => 0, 'sick' => 0, 'absent' => 0], 'percentage' => 0, 'upcomingTasks' => collect()];
        }

        $counts = $placement->attendances()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $attendance = [
            'present' => (int) $counts->get(AttendanceStatus::PRESENT->value, 0),
            'late' => (int) $counts->get(AttendanceStatus::LATE->value, 0),
            'permission' => (int) $placement->leaveRequests()->where('type', 'permission')->where('status', ApprovalStatus::APPROVED)->count(),
            'sick' => (int) $placement->leaveRequests()->where('type', 'sick')->where('status', ApprovalStatus::APPROVED)->count(),
            'absent' => (int) $counts->get(AttendanceStatus::ABSENT->value, 0),
        ];
        $all = $attendance['present'] + $attendance['late'] + $attendance['absent'];
        $percentage = $all > 0 ? (int) round((($attendance['present'] + $attendance['late']) / $all) * 100) : 0;
        $upcomingTasks = $placement->tasks()->with('project')->whereNotNull('due_date')
            ->whereDate('due_date', '>=', now()->toDateString())->where('status', '!=', TaskStatus::DONE)
            ->orderBy('due_date')->limit(5)->get();

        return compact('placement', 'attendance', 'percentage', 'upcomingTasks');
    }

    /**
     * Combine division capacity totals with application, placement and certificate indicators for
     * executive oversight.
     *
     * @param array $divisionQuotas Per-division quota and filled rows used in the executive summary.
     * @return array<int, array{0: string, 1: string, 2: string|int, 3: string, 4: string}>
     */
    private function executiveStats(array $divisionQuotas): array
    {
        $draftCertificates = Certificate::query()->whereHas('placement', fn ($q) => $q->countable())->status(CertificateStatus::Draft)->count();
        $issuedCertificates = Certificate::query()->whereHas('placement', fn ($q) => $q->countable())->issued()->count();
        $activePlacements = Placement::query()->active()->get();
        $summaries = app(AttendanceSummaryService::class)->forPlacements($activePlacements);
        $average = $summaries->isNotEmpty() ? round($summaries->avg('percentage'), 2) : 0;
        $occupied = collect($divisionQuotas)->sum('filled');

        return [
            ['??', 'Peserta Aktif', $activePlacements->count(), 'penempatan aktif', 'blue'],
            ['??', 'Kuota Terisi', $occupied, 'kapasitas hari ini', 'green'],
            ['??', 'Sertifikat Draft', $draftCertificates, 'belum terbit', 'orange'],
            ['??', 'Sertifikat Terbit', $issuedCertificates, 'seluruh periode', 'purple'],
            ['??', 'Rata-rata Kehadiran', "{$average}%", 'periode berjalan', 'green'],
        ];
    }

    /**
     * Build per-division capacity and filled counts across subdivisions using quota and placement
     * relations.
     *
     * @return array<int, array{name: string, quota: int, filled: int}>
     */
    private function divisionQuotas(): array
    {
        $divisions = Division::query()
            ->active()
            ->with([
                'subdivisions' => /** Load active subdivisions for the division breakdown. */ fn ($q) => $q->active()->with('quotas')->withCount([
                    'placements as active_placements_count' => /** Count active placements in each subdivision. */ fn ($pq) => $pq->active()->whereDate('start_date', '<=', today())->whereDate('end_date', '>=', today()),
                ]),
            ])
            ->orderBy('id')
            ->get();

        return $divisions->map(/** Compute quota and filled totals for the division. */ function (Division $division): array {
            $quota = (int) $division->subdivisions->sum(
                /** Sum the current quotas for the subdivision. */ fn ($subdivision) => $subdivision->quotas->sum('quota')
            );
            $filled = (int) $division->subdivisions->sum('active_placements_count');

            return [
                'name' => $division->name,
                'quota' => $quota,
                'filled' => $filled,
            ];
        })->all();
    }
}
