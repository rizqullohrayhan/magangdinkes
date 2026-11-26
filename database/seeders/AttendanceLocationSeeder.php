<?php

namespace Database\Seeders;

use App\Models\AttendanceLocation;
use Illuminate\Database\Seeder;

class AttendanceLocationSeeder extends Seeder
{
    public function run(): void
    {
        AttendanceLocation::query()->updateOrCreate(
            ['name' => 'Kantor Dinkes Jatim'],
            [
                'subdivision_id' => null,
                'address' => 'Jl. Ahmad Yani No. 118, Ketintang, Kec. Gayungan, Kota Surabaya, Jawa Timur 60231',
                // Koordinat placeholder: ganti dengan koordinat resmi kantor Dinas Kesehatan Provinsi Jawa Timur
                'latitude' => -7.3198700,
                'longitude' => 112.7327000,
                'radius_m' => 100,
                'is_active' => true,
            ]
        );
    }
}
