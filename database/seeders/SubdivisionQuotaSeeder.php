<?php

namespace Database\Seeders;

use App\Models\Subdivision;
use App\Models\SubdivisionQuota;
use Illuminate\Database\Seeder;

/** Set initial capacity for active subdivisions. */
class SubdivisionQuotaSeeder extends Seeder
{
    /** Seed missing quotas while preserving capacities already configured by SDMK. */
    public function run(): void
    {
        foreach (Subdivision::query()->active()->get() as $subdivision) {
            $quota = match ($subdivision->code) {
                'PPA', 'SDMKes', 'Survim', 'KGM' => 6,
                'Umpeg', 'Promkes', 'PKP', 'Farmasi' => 4,
                default => 3,
            };

            SubdivisionQuota::query()->firstOrCreate(['subdivision_id' => $subdivision->id], ['quota' => $quota]);
        }
    }
}