<?php

namespace App\Services;

use App\Enums\PlacementStatus;
use App\Models\Placement;
use App\Models\Subdivision;
use App\Models\SubdivisionQuota;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Supplies date-based placement availability for intake and SDMK, and coordinates quota locks with
 * application verification and master data.
 */
class SubdivisionQuotaService
{
    /**
     * Find the earliest quota covering the requested start date, optionally locking the row. The end
     * argument is currently unused.
     *
     * @param int $subdivisionId Primary key of the subdivision to query, or null when all are requested.
     * @param string $start Inclusive start date in YYYY-MM-DD format.
     * @param string $end Retained end date argument; the lookup uses only the start date.
     * @param bool $lock Whether the lookup must acquire a row lock inside the caller's transaction.
     * @return SubdivisionQuota|null
     */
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

    /**
     * Return the lowest remaining capacity of the applicable windows, or zero when options returns no
     * subdivision.
     *
     * @param int $subdivisionId Primary key of the subdivision to query, or null when all are requested.
     * @param string $start Inclusive start date in YYYY-MM-DD format.
     * @param string $end Inclusive end date in YYYY-MM-DD format.
     * @param int|null $excludePlacementId Optional placement ID excluded from its own quota usage when editing.
     * @return int
     */
    public function remainingForPeriod(
        int $subdivisionId,
        string $start,
        string $end,
        ?int $excludePlacementId = null,
    ): int {
        $subdivision = $this->options($start, $end, $excludePlacementId, $subdivisionId)->first();

        return (int) $subdivision?->period_remaining;
    }

    /**
     * Return active subdivisions in active divisions with overlapping quota windows. Count active
     * non-deleted placements intersecting the requested interval and quota window, excluding the edited
     * placement if supplied. Expose the minimum nonnegative remaining capacity across applicable windows
     * if a quota covers the start date.
     *
     * @param string $start Inclusive start date in YYYY-MM-DD format.
     * @param string $end Inclusive end date in YYYY-MM-DD format.
     * @param int|null $excludePlacementId Optional placement ID excluded from its own quota usage when editing.
     * @param int|null $subdivisionId Primary key of the subdivision to query, or null when all are requested.
     * @return Collection<int, Subdivision>
     */
    public function options(string $start, string $end, ?int $excludePlacementId = null, ?int $subdivisionId = null): Collection
    {
        $subdivisions = Subdivision::query()
            ->active()
            ->when($subdivisionId, /** Apply an optional subdivision filter. */ fn ($query) => $query->whereKey($subdivisionId))
            ->whereHas('division', /** Limit options to active divisions. */ fn ($query) => $query->active())
            ->with(['division', 'quotas' => /** Load quota periods intersecting the requested date range. */ fn ($query) => $query
                ->whereDate('period_start', '<=', $end)
                ->whereDate('period_end', '>=', $start)
                ->orderBy('period_start')])
            ->orderBy('name')
            ->get();

        $quotaIds = $subdivisions->flatMap(/** Flatten the quota IDs for the batched placement count. */ fn (Subdivision $subdivision) => $subdivision->quotas->pluck('id'));
        $filledByQuota = collect();

        if ($quotaIds->isNotEmpty()) {
            $filledByQuota = DB::table('subdivision_quotas as quotas')
                ->leftJoin('placements', /** Join active placements intersecting both the request and quota periods. */ function ($join) use ($excludePlacementId, $start, $end): void {
                    $join->on('placements.subdivision_id', '=', 'quotas.subdivision_id')
                        ->where('placements.status', PlacementStatus::ACTIVE->value)
                        ->whereNull('placements.deleted_at')
                        ->whereDate('placements.start_date', '<=', $end)
                        ->whereDate('placements.end_date', '>=', $start)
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

        return $subdivisions->map(/** Attach capacity and period-window display attributes to each subdivision. */ function (Subdivision $subdivision) use ($filledByQuota, $start): Subdivision {
            $quota = $subdivision->quotas->first(/** Find the first window active on the requested start date. */ fn (SubdivisionQuota $period) => $period->period_start->toDateString() <= $start);
            $windows = $subdivision->quotas->map(/** Compute nonnegative remaining capacity for this quota window. */ fn (SubdivisionQuota $period): array => [
                'start' => $period->period_start->toDateString(),
                'end' => $period->period_end->toDateString(),
                'remaining' => max(0, $period->quota - (int) $filledByQuota->get($period->id, 0)),
            ]);

            $subdivision->setAttribute('period_quota', $quota?->quota ?? 0);
            $subdivision->setAttribute('period_filled', $quota ? (int) $filledByQuota->get($quota->id, 0) : 0);
            $subdivision->setAttribute('period_remaining', $quota ? $windows->min('remaining') : 0);
            $subdivision->setAttribute('has_period_quota', $quota !== null);
            $subdivision->setAttribute('quota_windows', $windows->values()->all());
            $subdivision->setRelation('selectedQuota', $quota);

            return $subdivision;
        });
    }

    /**
     * Lock known quota rows in ascending ID order so competing placement transactions take their locks
     * in the same order.
     *
     * @param array $subdivisionIds Subdivision IDs whose quota rows must be locked.
     * @return Collection
     */
    public function lockForSubdivisions(array $subdivisionIds): Collection
    {
        $ids = SubdivisionQuota::query()->whereIn('subdivision_id', $subdivisionIds)->orderBy('id')->pluck('id');

        return new Collection($ids->map(/** Lock each quota by ascending ID. */ fn ($id) => SubdivisionQuota::query()->lockForUpdate()->find($id))->filter()->all());
    }

    /**
     * Require a quota on the placement start date and check every intersecting quota window. Count active
     * placements and overlapping reservations already planned in this transaction; append the new
     * reservation only after every window passes.
     *
     * @param array $row Placement candidate with subdivision_id, start_date and end_date.
     * @param Collection $lockedQuotas Quota rows already locked by the enclosing placement transaction.
     * @param array<int, array{subdivision_id: int, start_date: string, end_date: string}> $planned Previously reserved placement candidates, updated in place after validation.
     * @param int|null $excludePlacementId Optional placement ID excluded from its own quota usage when editing.
     * @return void
     * @throws ValidationException If the requested operation fails the business rules above.
     */
    public function reserve(array $row, Collection $lockedQuotas, array &$planned, ?int $excludePlacementId = null): void
    {
        $start = $row['start_date'];
        $end = $row['end_date'];
        $periods = $lockedQuotas->filter(/** Select the windows intersecting this placement in the same subdivision. */ fn (SubdivisionQuota $quota) =>
            $quota->subdivision_id === (int) $row['subdivision_id']
            && $quota->period_start->toDateString() <= $end
            && $quota->period_end->toDateString() >= $start);

        if (! $periods->contains(/** Require a window that starts on or before the placement start. */ fn (SubdivisionQuota $quota) => $quota->period_start->toDateString() <= $start)) {
            throw ValidationException::withMessages([
                'subdivision_id' => 'Kuota sub-bidang tidak mencakup tanggal mulai penempatan (sisa 0).',
            ]);
        }

        foreach ($periods as $quota) {
            $windowStart = max($start, $quota->period_start->toDateString());
            $windowEnd = min($end, $quota->period_end->toDateString());
            // A locking read sees placements committed by the previous holder of the quota lock.
            $filled = Placement::query()->active()
                ->where('subdivision_id', $quota->subdivision_id)
                ->whereDate('start_date', '<=', $windowEnd)
                ->whereDate('end_date', '>=', $windowStart)
                ->when($excludePlacementId, /** Omit the currently edited placement from its own capacity check. */ fn ($query) => $query->whereKeyNot($excludePlacementId))
                ->lockForUpdate()->get(['id'])->count();
            $inForm = count(array_filter($planned, /** Count planned reservations intersecting this quota window. */ fn (array $other) =>
                (int) $other['subdivision_id'] === $quota->subdivision_id
                && $other['start_date'] <= $windowEnd
                && $other['end_date'] >= $windowStart));

            if ($filled + $inForm >= $quota->quota) {
                throw ValidationException::withMessages([
                    'subdivision_id' => 'Kuota sub-bidang penuh untuk periode ini (sisa 0).',
                ]);
            }
        }

        $planned[] = $row;
    }

    /**
     * Lock active placements intersecting the quota period and sweep inclusive start and end dates to
     * compute peak concurrent use. Reject a quota below that peak.
     *
     * @param SubdivisionQuota $quota Proposed quota and date window to validate against active placement usage.
     * @return void
     * @throws ValidationException If the requested operation fails the business rules above.
     */
    public function assertQuotaNotBelowUsage(SubdivisionQuota $quota): void
    {
        $placements = Placement::query()->active()
            ->where('subdivision_id', $quota->subdivision_id)
            ->whereDate('start_date', '<=', $quota->period_end->toDateString())
            ->whereDate('end_date', '>=', $quota->period_start->toDateString())
            ->lockForUpdate()->get(['start_date', 'end_date']);

        $changes = [];
        foreach ($placements as $placement) {
            $start = $placement->start_date->toDateString();
            $afterEnd = $placement->end_date->copy()->addDay()->toDateString();
            $changes[$start] = ($changes[$start] ?? 0) + 1;
            $changes[$afterEnd] = ($changes[$afterEnd] ?? 0) - 1;
        }
        // End dates are inclusive, so each placement leaves the count on the following day.
        ksort($changes);
        $active = 0;
        $filled = 0;
        foreach ($changes as $change) {
            $active += $change;
            $filled = max($filled, $active);
        }

        if ($quota->quota < $filled) {
            throw ValidationException::withMessages([
                'quota' => "Kuota tidak boleh kurang dari {$filled} penempatan aktif yang beririsan.",
            ]);
        }
    }

    /**
     * Reject inclusive quota-period overlap in the same subdivision, optionally excluding the edited row.
     *
     * @param int $subdivisionId Primary key of the subdivision to query, or null when all are requested.
     * @param string $start Inclusive start date in YYYY-MM-DD format.
     * @param string $end Inclusive end date in YYYY-MM-DD format.
     * @param int|null $ignoreId Existing quota ID omitted from the overlap check when editing.
     * @return void
     * @throws ValidationException If the requested operation fails the business rules above.
     */
    public function assertNoOverlappingQuota(int $subdivisionId, string $start, string $end, ?int $ignoreId = null): void
    {
        $overlap = SubdivisionQuota::query()
            ->where('subdivision_id', $subdivisionId)
            ->whereDate('period_start', '<=', $end)
            ->whereDate('period_end', '>=', $start)
            ->when($ignoreId, /** Exclude the currently edited quota from overlap detection. */ fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();

        if ($overlap) {
            throw ValidationException::withMessages([
                'period_start' => 'Periode kuota sub-bidang tidak boleh tumpang tindih.',
            ]);
        }
    }
}
