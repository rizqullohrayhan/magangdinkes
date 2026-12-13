<?php

namespace Database\Seeders;

use App\Enums\InstitutionType;
use App\Models\Institution;
use Illuminate\Database\Seeder;

/** Populate example schools and universities for application intake. */
class InstitutionSeeder extends Seeder
{
    /** Populate example schools and universities for application intake. */
    public function run(): void
    {
        $institutions = [
            [
                'name' => 'Universitas Airlangga',
                'type' => InstitutionType::UNIVERSITY,
                'address' => 'Jl. Airlangga No. 4-6, Gubeng, Surabaya, Jawa Timur',
                'contact' => '031-5914042',
            ],
            [
                'name' => 'Institut Teknologi Sepuluh Nopember',
                'type' => InstitutionType::UNIVERSITY,
                'address' => 'Kampus ITS Sukolilo, Surabaya, Jawa Timur',
                'contact' => '031-5994251',
            ],
            [
                'name' => 'Universitas Negeri Surabaya',
                'type' => InstitutionType::UNIVERSITY,
                'address' => 'Jl. Ketintang, Gayungan, Surabaya, Jawa Timur',
                'contact' => '031-8280009',
            ],
            [
                'name' => 'Poltekkes Kemenkes Surabaya',
                'type' => InstitutionType::UNIVERSITY,
                'address' => 'Jl. Pucang Jajar Tengah No. 56, Surabaya, Jawa Timur',
                'contact' => '031-5027058',
            ],
            [
                'name' => 'Universitas Brawijaya',
                'type' => InstitutionType::UNIVERSITY,
                'address' => 'Jl. Veteran, Ketawanggede, Malang, Jawa Timur',
                'contact' => '0341-551611',
            ],
            [
                'name' => 'SMK Negeri 2 Surabaya',
                'type' => InstitutionType::SCHOOL,
                'address' => 'Jl. Tentara Genie Pelajar No. 26, Surabaya, Jawa Timur',
                'contact' => '031-5343708',
            ],
            [
                'name' => 'SMK Kesehatan Surabaya',
                'type' => InstitutionType::SCHOOL,
                'address' => 'Jl. Medokan Semampir Indah No. 27, Surabaya, Jawa Timur',
                'contact' => '031-5917040',
            ],
        ];

        foreach ($institutions as $institution) {
            $record = Institution::withTrashed()->firstOrNew(['name' => $institution['name'], 'type' => $institution['type']]);
            $record->fill([
                'type' => $institution['type'],
                'address' => $institution['address'],
                'contact' => $institution['contact'],
            ]);
            $record->trashed() ? $record->restore() : $record->save();
        }
    }
}
