<?php

namespace Database\Seeders;

use App\Models\Division;
use App\Models\Subdivision;
use Illuminate\Database\Seeder;

/** Populate organizational divisions and subdivisions for placement choices. */
class DivisionSeeder extends Seeder
{
    /** Populate organizational divisions and subdivisions for placement choices. */
    public function run(): void
    {
        $divisions = [
            ['code' => 'sekretariat', 'name' => 'Sekretariat', 'alias' => 'sekretariat'],
            ['code' => 'kesmas', 'name' => 'Kesehatan Masyarakat', 'alias' => 'kesmas'],
            ['code' => 'p2p', 'name' => 'Pencegahan dan Pengendalian Penyakit', 'alias' => 'p2p'],
            ['code' => 'yankes', 'name' => 'Pelayanan Kesehatan', 'alias' => 'yankes'],
            ['code' => 'sdmk', 'name' => 'Sumber Daya Kesehatan', 'alias' => 'sdmk'],
            ['code' => 'labkesda', 'name' => 'Laboratorium Kesehatan Daerah Surabaya', 'alias' => 'labkesda'],
            ['code' => 'mmb', 'name' => 'UPT Laboratorium Herbal Materia Medica Batu', 'alias' => 'mmb'],
        ];

        $divisionIds = [];
        foreach ($divisions as $division) {
            $model = Division::withTrashed()->firstOrNew(['code' => $division['code']]);
            $model->fill([
                'name' => $division['name'],
                'alias' => $division['alias'],
                'is_active' => true,
            ]);
            $model->trashed() ? $model->restore() : $model->save();
            $divisionIds[$division['code']] = $model->id;
        }

        $subdivisions = [
            ['division_code' => 'sekretariat', 'name' => 'Penyusunan Program dan Anggaran', 'alias' => 'PPA', 'code' => 'PPA'],
            ['division_code' => 'sekretariat', 'name' => 'Umum dan Kepegawaian', 'alias' => 'Umpeg', 'code' => 'Umpeg'],
            ['division_code' => 'sekretariat', 'name' => 'Keuangan', 'alias' => 'Keu', 'code' => 'Keu'],
            ['division_code' => 'kesmas', 'name' => 'Kesehatan Keluarga dan Gizi Masyarakat', 'alias' => 'KGM', 'code' => 'KGM'],
            ['division_code' => 'kesmas', 'name' => 'Tata Kelola Kesehatan Masyarakat', 'alias' => 'Takel Kesmas', 'code' => 'Takel Kesmas'],
            ['division_code' => 'kesmas', 'name' => 'Promosi Kesehatan dan Pemberdayaan Masyarakat', 'alias' => 'Promkes', 'code' => 'Promkes'],
            ['division_code' => 'p2p', 'name' => 'Pencegahan dan Pengendalian Penyakit Menular dan Penyakit Tidak Menular', 'alias' => 'P2PMPTM', 'code' => 'P2PMPTM'],
            ['division_code' => 'p2p', 'name' => 'Penyehatan Lingkungan', 'alias' => 'PenLing', 'code' => 'PenLing'],
            ['division_code' => 'p2p', 'name' => 'Surveilans dan Imunisasi', 'alias' => 'Survim', 'code' => 'Survim'],
            ['division_code' => 'yankes', 'name' => 'Pelayanan Kesehatan Primer', 'alias' => 'PKP', 'code' => 'PKP'],
            ['division_code' => 'yankes', 'name' => 'Pelayanan Kesehatan Rujukan', 'alias' => 'PKR', 'code' => 'PKR'],
            ['division_code' => 'yankes', 'name' => 'Tata Kelola Pelayanan Kesehatan', 'alias' => 'Takel Yankes', 'code' => 'Takel Yankes'],
            ['division_code' => 'sdmk', 'name' => 'Kefarmasian dan Alat Kesehatan', 'alias' => 'Farmasi', 'code' => 'Farmasi'],
            ['division_code' => 'sdmk', 'name' => 'Sumber Daya Manusia Kesehatan', 'alias' => 'SDMKes', 'code' => 'SDMKes'],
            ['division_code' => 'sdmk', 'name' => 'Pembiayaan Kesehatan', 'alias' => 'PemKes', 'code' => 'PemKes'],
            ['division_code' => 'labkesda', 'name' => 'Labkesda', 'alias' => 'Labkesda', 'code' => 'Labkesda'],
            ['division_code' => 'mmb', 'name' => 'Materia Medica Batu', 'alias' => 'MMB', 'code' => 'MMB'],
        ];

        foreach ($subdivisions as $sub) {
            $model = Subdivision::withTrashed()->firstOrNew(['code' => $sub['code']]);
            $model->fill([
                'division_id' => $divisionIds[$sub['division_code']],
                'name' => $sub['name'],
                'alias' => $sub['alias'],
                'is_active' => true,
            ]);
            $model->trashed() ? $model->restore() : $model->save();
        }
    }
}
