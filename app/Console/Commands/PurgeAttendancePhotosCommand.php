<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Services\SettingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/** Applies private attendance photo retention through photos:purge. */
class PurgeAttendancePhotosCommand extends Command
{
    protected $signature = 'photos:purge';

    protected $description = 'Menghapus foto presensi yang melewati masa simpan';

    /**
     * Process attendance created before the retention cutoff in batches of 200. Delete private check-in
     * and check-out photos and clear their paths, retaining hashes and attendance records. Print the
     * outcome.
     *
     * @param SettingService $settings Source of persisted workflow settings.
     * @return int Artisan success code after processing all matching rows.
     */
    public function handle(SettingService $settings): int
    {
        $before = now()->subDays($settings->getInt('photo_retention_days', 365));
        Attendance::query()->where('created_at', '<', $before)->where(/** Select records with at least one stored photo path. */ function ($q) {
            $q->whereNotNull('check_in_photo')->orWhereNotNull('check_out_photo');
        })
            ->chunkById(200, /** Purge private photos and clear their paths for the current ID batch. */ function ($rows): void {
                foreach ($rows as $attendance) {
                    foreach (['check_in_photo', 'check_out_photo'] as $field) {
                        if ($attendance->{$field}) {
                            Storage::disk('local')->delete($attendance->{$field});
                        }
                    } $attendance->update(['check_in_photo' => null, 'check_out_photo' => null]);
                }
            });
        $this->info('Foto presensi kedaluwarsa dihapus.');

        return self::SUCCESS;
    }
}
