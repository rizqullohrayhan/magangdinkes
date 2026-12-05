<?php

namespace App\Services;

use App\Enums\ActivityLogStatus;
use App\Enums\ApprovalStatus;
use App\Enums\AttendanceStatus;
use App\Enums\FinalReportStatus;
use App\Enums\PlacementStatus;
use App\Enums\TaskStatus;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\FinalReport;
use App\Models\LeaveRequest;
use App\Models\Placement;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InternPortalService
{
    public function activePlacement(User $user): ?Placement
    {
        return $user->intern?->placements()
            ->where('status', PlacementStatus::ACTIVE)
            ->with(['attendanceLocation', 'subdivision.division', 'supervisor.user'])
            ->latest('start_date')
            ->first();
    }

    public function checkIn(Placement $placement, array $data): Attendance
    {
        return DB::transaction(function () use ($placement, $data): Attendance {
            $now = now();
            $this->assertWorkingPlacementDay($placement, $now);
            $attendance = Attendance::query()->where('placement_id', $placement->id)->whereDate('date', $now)->lockForUpdate()->first();
            if ($attendance?->check_in_at !== null) {
                throw ValidationException::withMessages(['attendance' => 'Presensi masuk hari ini sudah tercatat.']);
            }

            $location = $placement->attendanceLocation;
            $distance = $this->distanceMeters((float) $location->latitude, (float) $location->longitude, (float) $data['latitude'], (float) $data['longitude']);
            $inside = $distance <= (int) $location->radius_m;
            $lateAt = Carbon::parse($now->toDateString().' '.app(SettingService::class)->getString('check_in_time', '08:00'))
                ->addMinutes(app(SettingService::class)->getInt('late_tolerance_minutes', 15));
            $status = ! $inside ? AttendanceStatus::OUTSIDERADIUS : ($now->gt($lateAt) ? AttendanceStatus::LATE : AttendanceStatus::PRESENT);
            $path = $data['photo']->store('attendance/'.$placement->id, 'local');

            if ($attendance === null) {
                $attendance = new Attendance(['placement_id' => $placement->id, 'date' => $now->toDateString()]);
            }
            $attendance->fill([
                'check_in_at' => $now,
                'check_in_photo' => $path,
                'check_in_latitude' => $data['latitude'],
                'check_in_longitude' => $data['longitude'],
                'check_in_distance_m' => $distance,
                'radius_snapshot_m' => $location->radius_m,
                'status' => $status,
                'approval_status' => $inside ? ApprovalStatus::AUTO : ApprovalStatus::PENDING,
            ])->save();

            return $attendance;
        });
    }

    public function checkOut(Placement $placement, array $data): Attendance
    {
        return DB::transaction(function () use ($placement, $data): Attendance {
            $now = now();
            $this->assertWorkingPlacementDay($placement, $now);
            $attendance = Attendance::query()->where('placement_id', $placement->id)->whereDate('date', $now)->lockForUpdate()->first();
            if ($attendance === null || $attendance->check_in_at === null) {
                throw ValidationException::withMessages(['attendance' => 'Presensi pulang memerlukan presensi masuk terlebih dahulu.']);
            }
            if ($attendance->check_out_at !== null) {
                throw ValidationException::withMessages(['attendance' => 'Presensi pulang hari ini sudah tercatat.']);
            }

            $location = $placement->attendanceLocation;
            $distance = $this->distanceMeters((float) $location->latitude, (float) $location->longitude, (float) $data['latitude'], (float) $data['longitude']);
            $inside = $distance <= (int) $location->radius_m;
            $path = $data['photo']->store('attendance/'.$placement->id, 'local');
            $attendance->fill([
                'check_out_at' => $now,
                'check_out_photo' => $path,
                'check_out_latitude' => $data['latitude'],
                'check_out_longitude' => $data['longitude'],
                'check_out_distance_m' => $distance,
                ...(! $inside ? ['status' => AttendanceStatus::OUTSIDERADIUS, 'approval_status' => ApprovalStatus::PENDING] : []),
            ])->save();

            return $attendance;
        });
    }

    public function submitLeave(Placement $placement, array $data): LeaveRequest
    {
        return DB::transaction(function () use ($placement, $data): LeaveRequest {
            $lockedPlacement = Placement::query()->whereKey($placement->id)->lockForUpdate()->firstOrFail();
            $this->assertPlacementDates($lockedPlacement, $data['start_date'], $data['end_date']);
            $overlap = LeaveRequest::query()->where('placement_id', $lockedPlacement->id)
                ->whereIn('status', [ApprovalStatus::PENDING, ApprovalStatus::APPROVED])
                ->whereDate('start_date', '<=', $data['end_date'])->whereDate('end_date', '>=', $data['start_date'])->exists();
            if ($overlap) {
                throw ValidationException::withMessages(['start_date' => 'Rentang tanggal bertumpang tindih dengan izin yang masih menunggu atau sudah disetujui.']);
            }
            $path = $data['attachment']->store('leave-requests/'.$lockedPlacement->id, 'local');

            return LeaveRequest::query()->create([
                'placement_id' => $lockedPlacement->id, 'type' => $data['type'], 'start_date' => $data['start_date'],
                'end_date' => $data['end_date'], 'reason' => $data['reason'], 'attachment_path' => $path,
                'status' => ApprovalStatus::PENDING,
            ]);
        });
    }

    public function submitCorrection(Placement $placement, Attendance $attendance, array $data): AttendanceCorrection
    {
        if ((int) $attendance->placement_id !== (int) $placement->id) {
            abort(403);
        }
        if (empty($data['proposed_check_in_at']) && empty($data['proposed_check_out_at'])) {
            throw ValidationException::withMessages(['proposed_check_in_at' => 'Isi waktu masuk atau waktu pulang yang diusulkan.']);
        }

        return DB::transaction(function () use ($attendance, $data): AttendanceCorrection {
            $lockedAttendance = Attendance::query()->whereKey($attendance->id)->lockForUpdate()->firstOrFail();
            if ($lockedAttendance->corrections()->pending()->exists()) {
                throw ValidationException::withMessages(['attendance_id' => 'Masih ada koreksi yang menunggu untuk presensi ini.']);
            }

            return $lockedAttendance->corrections()->create([
                'reason' => $data['reason'], 'proposed_check_in_at' => $data['proposed_check_in_at'] ?? null,
                'proposed_check_out_at' => $data['proposed_check_out_at'] ?? null, 'status' => ApprovalStatus::PENDING,
            ]);
        });
    }

    public function saveActivityLog(Placement $placement, array $data, ?ActivityLog $log = null): ActivityLog
    {
        $this->assertPlacementDates($placement, $data['date'], $data['date']);
        if ($log !== null && ((int) $log->placement_id !== (int) $placement->id || ! in_array($log->status, [ActivityLogStatus::DRAFT, ActivityLogStatus::REJECTED], true))) {
            abort(403);
        }
        if (! empty($data['task_id']) && ! $placement->tasks()->whereKey($data['task_id'])->exists()) {
            throw ValidationException::withMessages(['task_id' => 'Tugas yang dipilih bukan milik penempatan Anda.']);
        }
        $status = ! empty($data['submit']) ? ActivityLogStatus::SUBMITTED : ActivityLogStatus::DRAFT;
        if ($log !== null && $log->status === ActivityLogStatus::REJECTED && empty($data['submit'])) {
            $status = ActivityLogStatus::DRAFT;
        }
        $log ??= new ActivityLog(['placement_id' => $placement->id]);
        $log->fill([
            'task_id' => $data['task_id'] ?? null, 'date' => $data['date'], 'start_time' => $data['start_time'],
            'end_time' => $data['end_time'], 'description' => $data['description'], 'status' => $status,
        ])->save();

        return $log;
    }

    public function updateTask(Placement $placement, Task $task, array $data, User $user): Task
    {
        if ((int) $task->assigned_to !== (int) $placement->id) {
            abort(403);
        }
        $next = TaskStatus::from($data['status']);
        $allowed = match ($task->status) {
            TaskStatus::TODO => [TaskStatus::TODO, TaskStatus::DOING],
            TaskStatus::DOING => [TaskStatus::TODO, TaskStatus::DOING, TaskStatus::REVIEW],
            TaskStatus::REVIEW => [TaskStatus::DOING, TaskStatus::REVIEW],
            TaskStatus::DONE => [],
        };
        if (! in_array($next, $allowed, true)) {
            throw ValidationException::withMessages(['status' => 'Perubahan status tugas tersebut tidak diizinkan.']);
        }
        DB::transaction(function () use ($task, $next, $data, $user): void {
            $task->update(['status' => $next, 'progress' => $data['progress']]);
            if (filled($data['comment'] ?? null)) {
                TaskComment::query()->create(['task_id' => $task->id, 'user_id' => $user->id, 'body' => $data['comment']]);
            }
        });

        return $task->fresh();
    }

    public function uploadFinalReport(Placement $placement, array $data): FinalReport
    {
        return DB::transaction(function () use ($placement, $data): FinalReport {
            $placement = Placement::query()->whereKey($placement->id)->lockForUpdate()->firstOrFail();
            $latest = $placement->finalReports()->orderByDesc('version')->lockForUpdate()->first();
            if ($latest !== null && $latest->status !== FinalReportStatus::REVISION) {
                throw ValidationException::withMessages(['file' => 'Laporan baru dapat diunggah setelah '.__('terms.supervisor_lower').' meminta revisi.']);
            }
            $version = ($latest?->version ?? 0) + 1;
            $path = $data['file']->store('final-reports/'.$placement->id, 'local');

            return $placement->finalReports()->create([
                'version' => $version, 'file_path' => $path, 'status' => FinalReportStatus::SUBMITTED, 'submitted_at' => now(),
            ]);
        });
    }

    public function assertPlacementDates(Placement $placement, string $start, string $end): void
    {
        if ($start < $placement->start_date->toDateString() || $end > $placement->end_date->toDateString() || $end < $start) {
            throw ValidationException::withMessages(['start_date' => 'Tanggal harus berada dalam periode penempatan aktif.']);
        }
    }

    public function distanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): int
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return (int) round($earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a)));
    }

    private function assertWorkingPlacementDay(Placement $placement, Carbon $now): void
    {
        $this->assertPlacementDates($placement, $now->toDateString(), $now->toDateString());
        $workingDays = app(SettingService::class)->getArray('working_days', ['1', '2', '3', '4', '5']);
        if (! in_array((string) $now->isoWeekday(), $workingDays, true)) {
            throw ValidationException::withMessages(['attendance' => 'Presensi hanya dapat dilakukan pada hari kerja.']);
        }
    }
}
