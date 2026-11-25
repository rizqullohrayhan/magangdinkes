<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class DivisionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();
        \App\Models\Division::truncate();
        \App\Models\Subdivision::truncate();

        $divisions = [
            ['code' => 'sekretariat', 'name' => 'Sekretariat', 'alias' => 'sekretariat'],
            ['code' => 'kesmas', 'name' => 'Kesehatan Masyarakat', 'alias' => 'kesmas'],
            ['code' => 'p2p', 'name' => 'Pencegahan dan Pengendalian Penyakit', 'alias' => 'p2p'],
            ['code' => 'yankes', 'name' => 'Pelayanan Kesehatan', 'alias' => 'yankes'],
            ['code' => 'sdmk', 'name' => 'Sumber Daya Kesehatan', 'alias' => 'sdmk'],
            ['code' => 'labkesda', 'name' => 'Laboratorium Kesehatan Daerah Surabaya', 'alias' => 'labkesda'],
            ['code' => 'mmb', 'name' => 'UPT Laboratorium Herbal Materia Medica Batu', 'alias' => 'mmb'],
        ];

        foreach ($divisions as $division) {
            \App\Models\Division::create($division);
        }

        $subdivisions = [
            ['division_id' => '1', 'name' => 'Penyusunan Program dan Anggaran', 'alias' => 'PPA', 'code' => 'PPA'],
            ['division_id' => '1', 'name' => 'Umum dan Kepegawaian', 'alias' => 'Umpeg', 'code' => 'Umpeg'],
            ['division_id' => '1', 'name' => 'Keuangan', 'alias' => 'Keu', 'code' => 'Keu'],
            ['division_id' => '2', 'name' => 'Kesehatan Keluarga dan Gizi Masyarakat', 'alias' => 'KGM', 'code' => 'KGM'],
            ['division_id' => '2', 'name' => 'Tata Kelola Kesehatan Masyarakat', 'alias' => 'Takel Kesmas', 'code' => 'Takel Kesmas'],
            ['division_id' => '2', 'name' => 'Promosi Kesehatan dan Pemberdayaan Masyarakat', 'alias' => 'Promkes', 'code' => 'Promkes'],
            ['division_id' => '3', 'name' => 'Pencegahan dan Pengendalian Penyakit Menular dan Penyakit Tidak Menular', 'alias' => 'P2PMPTM', 'code' => 'P2PMPTM'],
            ['division_id' => '3', 'name' => 'Penyehatan Lingkungan', 'alias' => 'PenLing', 'code' => 'PenLing'],
            ['division_id' => '3', 'name' => 'Surveilans dan Imunisasi', 'alias' => 'Survim', 'code' => 'Survim'],
            ['division_id' => '4', 'name' => 'Pelayanan Kesehatan Primer', 'alias' => 'PKP', 'code' => 'PKP'],
            ['division_id' => '4', 'name' => 'Pelayanan Kesehatan Rujukan', 'alias' => 'PKR', 'code' => 'PKR'],
            ['division_id' => '4', 'name' => 'Tata Kelola Pelayanan Kesehatan', 'alias' => 'Takel Yankes', 'code' => 'Takel Yankes'],
            ['division_id' => '5', 'name' => 'Kefarmasian dan Alat Kesehatan', 'alias' => 'Farmasi', 'code' => 'Farmasi'],
            ['division_id' => '5', 'name' => 'Sumber Daya Manusia Kesehatan', 'alias' => 'SDMKes', 'code' => 'SDMKes'],
            ['division_id' => '5', 'name' => 'Pembiayaan Kesehatan', 'alias' => 'PemKes', 'code' => 'PemKes'],
            ['division_id' => '6', 'name' => 'Labkesda', 'alias' => 'Labkesda', 'code' => 'Labkesda'],
            ['division_id' => '7', 'name' => 'Materia Medica Batu', 'alias' => 'MMB', 'code' => 'MMB'],
        ];

        foreach ($subdivisions as $sub) {
            \App\Models\Subdivision::create($sub);
        }

        Schema::enableForeignKeyConstraints();
    }
}
