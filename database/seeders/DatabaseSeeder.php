<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            SettingSeeder::class,
            GradeComponentSeeder::class,
            DivisionSeeder::class,
            SubdivisionQuotaSeeder::class,
            AttendanceLocationSeeder::class,
            InstitutionSeeder::class,
        ]);

        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
        }
    }
}
