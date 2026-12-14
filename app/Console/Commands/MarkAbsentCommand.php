<?php

namespace App\Console\Commands;

use App\Enums\ApprovalStatus;
use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Placement;
use App\Services\SettingService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Creates missing absent attendance records for active placements on configured workdays, via the
 * scheduler or attendance:mark-absent.
 */
class MarkAbsentCommand extends Command
{
    protected $signature = 'attendance:mark-absent {--date= : Tanggal YYYY-MM-DD untuk pemrosesan ulang}';

    protected $description = 'Membuat presensi alpa untuk penempatan aktif pada hari kerja tanpa presensi atau izin disetujui';

    /**
     * Skip non-workdays and dates beyond the cancellation cutoff. Lock each eligible placement and
     * insert auto-approved absent attendance only when no attendance and no covering approved leave
     * exists. Print the outcome.
     *
     * @param SettingService $settings Source of persisted workflow settings.
     * @return int Artisan success code after processing or skipping the day.
     */
    public function handle(SettingService $settings): int
    {
        $date = $this->option('date') ?: now('Asia/Jakarta')->toDateString();
        $day = (string) Carbon::parse($date)->isoWeekday();
        if (! in_array($day, $settings->getArray('working_days', ['1', '2', '3', '4', '5']), true)) {
            $this->info('Tanggal bukan hari kerja.');

            return self::SUCCESS;
        }
        $eligible = Placement::query()->active()->whereDate('start_date', '<=', $date)->whereDate('end_date', '>=', $date)
            ->where(fn ($q) => $q->whereNull('cancellation_effective_date')->orWhereDate('cancellation_effective_date', '>=', $date));
        $placements = (clone $eligible)->pluck('id');
        foreach ($placements as $id) {
            DB::transaction(/** Serialize the existence check and absent insert behind the placement lock. */ function () use ($id, $date, $eligible): void {
                if (! (clone $eligible)->whereKey($id)->lockForUpdate()->first()) {
                    return;
                }
                $exists = Attendance::query()->where('placement_id', $id)->whereDate('date', $date)->exists();
                $leave = DB::table('leave_requests')->where('placement_id', $id)->where('status', 'approved')->whereDate('start_date', '<=', $date)->whereDate('end_date', '>=', $date)->exists();
                if (! $exists && ! $leave) {
                    Attendance::query()->create(['placement_id' => $id, 'date' => $date, 'status' => AttendanceStatus::ABSENT, 'approval_status' => ApprovalStatus::AUTO]);
                }
            });
        }
        $this->info('Presensi alpa diproses.');

        return self::SUCCESS;
    }
}
