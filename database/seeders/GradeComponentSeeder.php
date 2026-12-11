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
            ['name' => 'Kedisiplian dan Kehadiran', 'weight' => 12.50, 'sort_order' => 1],
            ['name' => 'Berfikir Kritis, Kreatifitas dan Analitis', 'weight' => 12.50, 'sort_order' => 2],
            ['name' => 'Kemampuan Komunikasi Lisan', 'weight' => 12.50, 'sort_order' => 3],
            ['name' => 'Kemampuan Komunikasi Tertulis', 'weight' => 12.50, 'sort_order' => 4],
            ['name' => 'Penampilan', 'weight' => 12.50, 'sort_order' => 5],
            ['name' => 'Kemampuan Teknikal', 'weight' => 12.50, 'sort_order' => 6],
            ['name' => 'Kemampuan Bekerja Sama dalam Tim', 'weight' => 12.50, 'sort_order' => 7],
            ['name' => 'Hasil Pekerjaan (Kontribusi)', 'weight' => 12.50, 'sort_order' => 8],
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
