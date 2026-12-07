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
                // These are placeholder coordinates for the provincial health office.
                'latitude' => -7.3198700,
                'longitude' => 112.7327000,
                'radius_m' => 100,
                'is_active' => true,
            ]
        );
    }
}
