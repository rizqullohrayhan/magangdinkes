<?php

namespace Database\Seeders;

use App\Models\AttendanceLocation;
use Illuminate\Database\Seeder;

/** Create or update the example main-office attendance location. */
class AttendanceLocationSeeder extends Seeder
{
    /** Create or update the example main-office attendance location. */
    public function run(): void
    {
        AttendanceLocation::query()->updateOrCreate(
            ['name' => 'Kantor Dinkes Jatim'],
            [
                'subdivision_id' => null,
                'address' => 'Jl. Ahmad Yani No. 118, Ketintang, Kec. Gayungan, Kota Surabaya, Jawa Timur 60231',
                'latitude' => -7.325239,
                'longitude' => 112.730027,
                'radius_m' => 173,
                'is_active' => true,
            ]
        );
    }
}
