<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Services\SettingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PurgeAttendancePhotosCommand extends Command
{
    protected $signature = 'photos:purge';

    protected $description = 'Menghapus foto presensi yang melewati masa simpan';

    public function handle(SettingService $settings): int
    {
        $before = now()->subDays($settings->getInt('photo_retention_days', 365));
        Attendance::query()->where('created_at', '<', $before)->where(function ($q) {
            $q->whereNotNull('check_in_photo')->orWhereNotNull('check_out_photo');
        })
            ->chunkById(200, function ($rows): void {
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
