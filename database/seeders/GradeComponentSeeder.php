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
            [
                'name' => 'Kedisiplian dan Kehadiran',
                'weight' => 12.50,
                'sort_order' => 1,
                'desc_kurang' => 'Menunjukkan performa yang kurang memuaskan dalam hal kedisiplinan dan kehadiran. Terdapat pola keterlambatan yang sering dan beberapa ketidakhadiran tanpa pemberitahuan yang jelas, yang sangat mengganggu dan menghambat penyelesaian kinerja magang. Hal ini menunjukkan kurangnya komitmen terhadap jadwal dan tanggung jawab.',
                'desc_cukup' => 'Menunjukkan performa yang cukup baik. mahasiswa datang tepat waktu dan kehadirannya stabil. Ada beberapa insiden kecil keterlambatan atau ketidakhadiran yang selalu diinformasikan sebelumnya dan dengan alasan yang dapat diterima. Mahasiswa Magang juga patuh terhadap jam kerja yang berlaku.',
                'desc_baik' => 'Tingkat kedisiplinan dan kehadiran yang sangat baik. Mahasiswa selalu datang tepat waktu, bahkan sering kali tiba lebih awal untuk mempersiapkan diri. Tidak ada catatan keterlambatan atau ketidakhadiran yang tidak beralasan. Selain itu, mahasiswa secara konsisten mematuhi jam kerja yang ditetapkan dan memanfaatkan waktu kerja dengan efektif. mahasiswa juga proaktif dalam menginformasikan jika ada keperluan mendesak yang menyebabkan sedikit penyesuaian jadwal.',
            ],
            [
                'name' => 'Berfikir Kritis, Kreatifitas dan Analitis', 
                'weight' => 12.50, 
                'sort_order' => 2,
                'desc_kurang' => 'Kurang menunjukkan kemampuan berpikir kritis, kreatif, dan analitis yang cukup baik',
                'desc_cukup' => 'Menunjukkan kemampuan berpikir kritis, kreatif, dan analitis yang cukup baik',
                'desc_baik' => 'Menunjukkan kemampuan berpikir kritis, kreatif, dan analitis yang sangat baik',
            ],
            [
                'name' => 'Kemampuan Komunikasi Lisan', 'weight' => 12.50, 'sort_order' => 3,
                'desc_kurang' => 'Kurang mampu melakukan komunikasi lisan dalam pekerjaan',
                'desc_cukup' => 'Mampu melakukan komunikasi lisan dalam pekerjaan dengan cukup baik',
                'desc_baik' => 'Mampu melakukan komunikasi lisan dalam pekerjaan dengan sangat baik',
            ],
            [
                'name' => 'Kemampuan Komunikasi Tertulis', 'weight' => 12.50, 'sort_order' => 4,
                'desc_kurang' => 'Kurang mampu melakukan komunikasi tertulis dalam pekerjaan',
                'desc_cukup' => 'Mampu melakukan komunikasi tertulis dalam pekerjaan dengan cukup baik',
                'desc_baik' => 'Mampu melakukan komunikasi tertulis dalam pekerjaan dengan sangat baik',
            ],
            [
                'name' => 'Penampilan', 'weight' => 12.50, 'sort_order' => 5,
                'desc_kurang' => 'Pakaian yang kurang memuaskan. Terdapat beberapa insiden di mana pakaian yang dikenakan sangat tidak sesuai dengan standar profesional, kurang bersih, atau terlalu santai untuk lingkungan kerja. Hal ini dapat menimbulkan kesan kurangnya komitmen atau pemahaman terhadap etika profesional',
                'desc_cukup' => 'Pakaian yang dikenakan kurang sesuai dengan etika profesional di tempat kerja kami atau terlihat kurang rapi.',
                'desc_baik' => 'Pakaian yang baik, penampilan yang sangat profesional dan rapi sepanjang periode magang. Pakaiannya selalu sesuai dengan etika berpakaian di lingkungan kerja kami, bersih, dan tertata dengan baik.',
            ],
            [
                'name' => 'Kemampuan Teknikal', 'weight' => 12.50, 'sort_order' => 6,
                'desc_kurang' => 'Kurang menguasai kemampuan dasar teknis untuk melaksanakan pekerjaan magang',
                'desc_cukup' => 'Cukup menguasai kemampuan dasar teknis untuk melaksanakan pekerjaan magang',
                'desc_baik' => 'Sangat menguasai kemampuan dasar teknis untuk melaksanakan pekerjaan magang',
            ],
            [
                'name' => 'Kemampuan Bekerja Sama dalam Tim', 'weight' => 12.50, 'sort_order' => 7,
                'desc_kurang' => 'Kurang mampu bekerja sama dalam tim',
                'desc_cukup' => 'Dapat bekerja sama dalam tim dengan cukup baik',
                'desc_baik' => 'Dapat bekerja sama dalam tim dengan sangat baik',
            ],
            [
                'name' => 'Hasil Pekerjaan (Kontribusi)', 'weight' => 12.50, 'sort_order' => 8,
                'desc_kurang' => 'Pekerjaan kurang memuaskan dan tidak memberikan kontribusi terhadap pekerjaan tim',
                'desc_cukup' => 'Hasil pekerjaan cukup memuaskan dan cukup memberikan kontribusi terhadap pekerjaan tim',
                'desc_baik' => 'Hasil pekerjaan memuaskan dan memberikan kontribusi terhadap pekerjaan tim',
            ],
        ];

        foreach ($components as $component) {
            GradeComponent::query()->updateOrCreate(
                ['name' => $component['name']],
                [
                    'weight' => $component['weight'],
                    'sort_order' => $component['sort_order'],
                    'is_active' => true,
                    'desc_kurang' => $component['desc_kurang'],
                    'desc_cukup' => $component['desc_cukup'],
                    'desc_baik' => $component['desc_baik'],
                ]
            );
        }
    }
}
