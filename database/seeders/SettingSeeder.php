<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/** Seed workflow defaults while preserving existing camera mode and checkout settings. */
class SettingSeeder extends Seeder
{
    /** Seed workflow defaults while preserving existing camera mode and checkout settings. */
    public function run(): void
    {
        $settings = [
            [
                'name' => 'min_attendance_percent',
                'value' => '80',
                'description' => 'Persentase kehadiran minimal untuk kelayakan sertifikat (%)',
            ],
            [
                'name' => 'check_in_time',
                'value' => '08:00',
                'description' => 'Jam masuk standar peserta magang (WIB)',
            ],
            [
                'name' => 'late_tolerance_minutes',
                'value' => '15',
                'description' => 'Toleransi keterlambatan presensi masuk (menit)',
            ],
            [
                'name' => 'photo_retention_days',
                'value' => '365',
                'description' => 'Masa retensi file foto presensi (hari)',
            ],
            [
                'name' => 'working_days',
                'value' => '1,2,3,4,5',
                'description' => 'Hari kerja aktif (1=Senin hingga 7=Minggu)',
            ],
        ];

        foreach ($settings as $setting) {
            Setting::query()->updateOrCreate(
                ['name' => $setting['name']],
                [
                    'value' => $setting['value'],
                    'description' => $setting['description'],
                ]
            );
        }

        $this->call(EmailChangeSettingSeeder::class);

        foreach ([
            'attendance_photo_mode' => ['live_camera', 'Mode foto presensi'],
            'min_check_out_time' => ['16:00', 'Jam paling awal presensi pulang'],
            'min_check_out_time_friday' => [null, 'Jam paling awal presensi pulang Jumat'],
        ] as $name => [$value, $description]) {
            Setting::query()->firstOrCreate(['name' => $name], compact('value', 'description'));
        }
    }
}
