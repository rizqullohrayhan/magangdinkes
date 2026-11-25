<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DivisionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $divisions = [
            ['code' => 'SDMK', 'name' => 'Sumber Daya Manusia Kesehatan', 'alias' => 'SDMK'],
            ['code' => 'PIM', 'name' => 'Pimpinan', 'alias' => 'PIM'],
        ];

        foreach ($divisions as $division) {
            \App\Models\Division::create($division);
        }
    }
}
