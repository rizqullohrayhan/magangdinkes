<?php

namespace App\Services;

use App\Enums\PlacementStatus;
use App\Models\Placement;
use App\Models\Subdivision;
use App\Models\SubdivisionQuota;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubdivisionQuotaService
{
    public function quotaForPeriod(int $subdivisionId, string $start, string $end, bool $lock = false): ?SubdivisionQuota
    {
        $query = SubdivisionQuota::query()
            ->where('subdivision_id', $subdivisionId)
            ->whereDate('period_start', '<=', $start)
            ->whereDate('period_end', '>=', $start)
            ->orderBy('period_start');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    public function remainingForPeriod(
        int $subdivisionId,
        string $start,
        string $end,
        ?int $excludePlacementId = null,
        bool $lock = false,
    ): int {
        $quota = $this->quotaForPeriod($subdivisionId, $start, $end, $lock);

        if ($quota === null) {
            return 0;
        }

        $filled = Placement::query()
            ->active()
            ->where('subdivision_id', $subdivisionId)
            ->whereDate('start_date', '<=', $quota->period_end->toDateString())
            ->whereDate('end_date', '>=', $quota->period_start->toDateString())
            ->when($excludePlacementId, fn ($query) => $query->where('id', '!=', $excludePlacementId))
            ->count();

        return max(0, $quota->quota - $filled);
    }

    /** @return Collection<int, Subdivision> */
    public function options(string $start, string $end, ?int $excludePlacementId = null): Collection
    {
        $subdivisions = Subdivision::query()
            ->active()
            ->whereHas('division', fn ($query) => $query->active())
            ->with(['division', 'quotas' => fn ($query) => $query
                ->whereDate('period_start', '<=', $start)
                ->whereDate('period_end', '>=', $start)
                ->orderBy('period_start')])
            ->orderBy('name')
            ->get();

        $quotaIds = $subdivisions->flatMap(fn (Subdivision $subdivision) => $subdivision->quotas->pluck('id'));
        $filledByQuota = collect();

        if ($quotaIds->isNotEmpty()) {
            $filledByQuota = DB::table('subdivision_quotas as quotas')
                ->leftJoin('placements', function ($join) use ($excludePlacementId): void {
                    $join->on('placements.subdivision_id', '=', 'quotas.subdivision_id')
                        ->where('placements.status', PlacementStatus::ACTIVE->value)
                        ->whereNull('placements.deleted_at')
                        ->whereColumn('placements.start_date', '<=', 'quotas.period_end')
                        ->whereColumn('placements.end_date', '>=', 'quotas.period_start');

                    if ($excludePlacementId !== null) {
                        $join->where('placements.id', '!=', $excludePlacementId);
                    }
                })
                ->whereIn('quotas.id', $quotaIds)
                ->groupBy('quotas.id')
                ->selectRaw('quotas.id, COUNT(placements.id) as filled')
                ->pluck('filled', 'id');
        }

        return $subdivisions->map(function (Subdivision $subdivision) use ($filledByQuota): Subdivision {
            $quota = $subdivision->quotas->first();
            $filled = $quota === null ? 0 : (int) $filledByQuota->get($quota->id, 0);

            $subdivision->setAttribute('period_quota', $quota?->quota ?? 0);
            $subdivision->setAttribute('period_filled', $filled);
            $subdivision->setAttribute('period_remaining', max(0, ($quota?->quota ?? 0) - $filled));
            $subdivision->setAttribute('has_period_quota', $quota !== null);
            $subdivision->setRelation('selectedQuota', $quota);

            return $subdivision;
        });
    }

    public function assertAvailable(int $subdivisionId, string $start, string $end, ?int $excludePlacementId = null): SubdivisionQuota
    {
        $quota = $this->quotaForPeriod($subdivisionId, $start, $end, lock: true);

        if ($quota === null) {
            throw ValidationException::withMessages([
                'subdivision_id' => 'Kuota sub-bidang tidak mencakup periode penempatan yang dipilih.',
            ]);
        }

        $filled = Placement::query()
            ->active()
            ->where('subdivision_id', $subdivisionId)
            ->whereDate('start_date', '<=', $quota->period_end->toDateString())
            ->whereDate('end_date', '>=', $quota->period_start->toDateString())
            ->when($excludePlacementId, fn ($query) => $query->where('id', '!=', $excludePlacementId))
            ->count();

        if ($filled >= $quota->quota) {
            throw ValidationException::withMessages([
                'subdivision_id' => 'Kuota sub-bidang tersebut sudah penuh untuk periode ini.',
            ]);
        }

        return $quota;
    }

    public function assertQuotaNotBelowUsage(SubdivisionQuota $quota): void
    {
        $filled = Placement::query()
            ->active()
            ->where('subdivision_id', $quota->subdivision_id)
            ->whereDate('start_date', '<=', $quota->period_end->toDateString())
            ->whereDate('end_date', '>=', $quota->period_start->toDateString())
            ->count();

        if ($quota->quota < $filled) {
            throw ValidationException::withMessages([
                'quota' => "Kuota tidak boleh kurang dari {$filled} penempatan aktif yang sudah tercatat.",
            ]);
        }
    }

    public function assertNoOverlappingQuota(int $subdivisionId, string $start, string $end, ?int $ignoreId = null): void
    {
        $overlap = SubdivisionQuota::query()
            ->where('subdivision_id', $subdivisionId)
            ->whereDate('period_start', '<=', $end)
            ->whereDate('period_end', '>=', $start)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();

        if ($overlap) {
            throw ValidationException::withMessages([
                'period_start' => 'Periode kuota sub-bidang tidak boleh tumpang tindih.',
            ]);
        }
    }
}
