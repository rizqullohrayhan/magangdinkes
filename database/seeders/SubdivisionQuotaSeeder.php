<?php

namespace Database\Seeders;

use App\Models\Subdivision;
use App\Models\SubdivisionQuota;
use Illuminate\Database\Seeder;

/** Set current and next quarter capacity for active subdivisions. */
class SubdivisionQuotaSeeder extends Seeder
{
    /** Set current and next quarter capacity for active subdivisions. */
    public function run(): void
    {
        $currentStart = now()->startOfQuarter()->toDateString();
        $currentEnd = now()->endOfQuarter()->toDateString();

        $nextPeriod = now()->addQuarterNoOverflow();
        $nextStart = $nextPeriod->copy()->startOfQuarter()->toDateString();
        $nextEnd = $nextPeriod->copy()->endOfQuarter()->toDateString();

        $subdivisions = Subdivision::query()->active()->get();

        foreach ($subdivisions as $subdivision) {
            $quota = match ($subdivision->code) {
                'PPA', 'SDMKes', 'Survim', 'KGM' => 6,
                'Umpeg', 'Promkes', 'PKP', 'Farmasi' => 4,
                default => 3,
            };

            $this->upsertQuota($subdivision->id, $currentStart, $currentEnd, $quota);
            $this->upsertQuota($subdivision->id, $nextStart, $nextEnd, $quota);
        }
    }

    /** Update or insert capacity for the subdivision and exact date window. */
    private function upsertQuota(int $subdivisionId, string $periodStart, string $periodEnd, int $quota): void
    {
        $record = SubdivisionQuota::query()
            ->where('subdivision_id', $subdivisionId)
            ->whereDate('period_start', $periodStart)
            ->whereDate('period_end', $periodEnd)
            ->first();

        if ($record !== null) {
            $record->update(['quota' => $quota]);

            return;
        }

        SubdivisionQuota::query()->create([
            'subdivision_id' => $subdivisionId,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'quota' => $quota,
        ]);
    }
}
