<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Run the master data seeds and add demo fixtures in the local environment. */
class DatabaseSeeder extends Seeder
{
    /** Run the master data seeds and add demo fixtures in the local environment. */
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
        } else {
            $this->call([
                AdminSeeder::class,
            ]);
        }
    }
}
