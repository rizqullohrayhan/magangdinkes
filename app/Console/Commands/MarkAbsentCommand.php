<?php

namespace App\Console\Commands;

use App\Enums\ApprovalStatus;
use App\Enums\AttendanceStatus;
use App\Enums\PlacementStatus;
use App\Models\Attendance;
use App\Models\Placement;
use App\Services\SettingService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MarkAbsentCommand extends Command
{
    protected $signature = 'attendance:mark-absent {--date= : Tanggal YYYY-MM-DD untuk pemrosesan ulang}';

    protected $description = 'Membuat presensi alpa untuk penempatan aktif pada hari kerja tanpa presensi atau izin disetujui';

    public function handle(SettingService $settings): int
    {
        $date = $this->option('date') ?: now('Asia/Jakarta')->toDateString();
        $day = (string) Carbon::parse($date)->isoWeekday();
        if (! in_array($day, $settings->getArray('working_days', ['1', '2', '3', '4', '5']), true)) {
            $this->info('Tanggal bukan hari kerja.');

            return self::SUCCESS;
        }
        $placements = Placement::query()->where('status', PlacementStatus::ACTIVE)->whereDate('start_date', '<=', $date)->whereDate('end_date', '>=', $date)->pluck('id');
        foreach ($placements as $id) {
            DB::transaction(function () use ($id, $date): void {
                Placement::query()->whereKey($id)->lockForUpdate()->first();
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
