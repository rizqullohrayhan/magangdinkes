<?php

namespace Database\Seeders;

use App\Models\GradeComponent;
use Illuminate\Database\Seeder;

/** Populate active evaluation components and their starting weights. */
class GradeComponentSeeder extends Seeder
{
    /** Populate active evaluation components and their starting weights. */
    public function run(): void
    {
        $components = [
            ['name' => 'Disiplin & kehadiran', 'weight' => 20.00, 'sort_order' => 1],
            ['name' => 'Kualitas pekerjaan', 'weight' => 30.00, 'sort_order' => 2],
            ['name' => 'Inisiatif', 'weight' => 15.00, 'sort_order' => 3],
            ['name' => 'Komunikasi & kerja sama', 'weight' => 15.00, 'sort_order' => 4],
            ['name' => 'Laporan akhir', 'weight' => 20.00, 'sort_order' => 5],
        ];

        foreach ($components as $component) {
            GradeComponent::query()->updateOrCreate(
                ['name' => $component['name']],
                [
                    'weight' => $component['weight'],
                    'sort_order' => $component['sort_order'],
                    'is_active' => true,
                ]
            );
        }
    }
}
