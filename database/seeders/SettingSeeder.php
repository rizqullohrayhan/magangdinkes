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
            [
                'name' => 'application_max_members',
                'value' => '10',
                'description' => 'Batas jumlah peserta per pengajuan magang',
            ],
            [
                'name' => 'attendance_photo_mode',
                'value' => 'live_camera',
                'description' => 'Mode foto presensi (live_camera atau off)',
            ],
            [
                'name' => 'min_check_out_time',
                'value' => '16:00',
                'description' => 'Jam paling awal presensi pulang (WIB)',
            ],
            [
                'name' => 'min_check_out_time_friday',
                'value' => null,
                'description' => 'Jam paling awal presensi pulang Jumat (WIB, nullable)',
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

        // foreach ([
        //     'attendance_photo_mode' => ['live_camera', 'Mode foto presensi'],
        //     'min_check_out_time' => ['16:00', 'Jam paling awal presensi pulang'],
        //     'min_check_out_time_friday' => [null, 'Jam paling awal presensi pulang Jumat'],
        // ] as $name => [$value, $description]) {
        //     Setting::query()->firstOrCreate(['name' => $name], compact('value', 'description'));
        // }

        if (!app()->environment('local')) {
            $letterSettings = [
                [
                    'name' => 'letter_signer_position',
                    'value' => 'Kepala Dinas Kesehatan Provinsi Jawa Timur',
                    'description' => 'Jabatan penandatangan surat (sertifikat dan surat penerimaan)',
                ],
                [
                    'name' => 'letter_signer_name',
                    'value' => 'Prof. Dr. dr. ERWIN ASTHA TRIYONO, Sp.PD-KPTI., FINASIM., M.A.R.S',
                    'description' => 'Nama penandatangan surat (sertifikat dan surat penerimaan)',
                ],
                [
                    'name' => 'letter_signer_rank',
                    'value' => 'Pembina Utama Muda (IV/c)',
                    'description' => 'Pangkat penandatangan surat (sertifikat dan surat penerimaan)',
                ],
                [
                    'name' => 'letter_signer_nip',
                    'value' => '196904202005011009',
                    'description' => 'NIP penandatangan surat (sertifikat dan surat penerimaan)',
                ],
                [
                    'name' => 'letter_contact_name',
                    'value' => 'Fitria Ainur Rohmah, S.KM.',
                    'description' => 'Nama narahubung magang (sertifikat dan surat penerimaan, nullable)',
                ],
                [
                    'name' => 'letter_contact_phone',
                    'value' => '081234567890',
                    'description' => 'Nomor telepon narahubung magang (sertifikat dan surat penerimaan, nullable)',
                ],
            ];

            foreach ($letterSettings as $ls) {
                Setting::query()->firstOrCreate(
                    ['name' => $ls['name']], 
                    [
                        'value' => $ls['value'],
                        'description' => $ls['description'],
                    ]
                );
            }
        }
    }
}
