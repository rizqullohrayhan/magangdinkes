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
    ): int {
        $subdivision = $this->options($start, $end, $excludePlacementId, $subdivisionId)->first();

        return (int) $subdivision?->period_remaining;
    }

    /** @return Collection<int, Subdivision> */
    public function options(string $start, string $end, ?int $excludePlacementId = null, ?int $subdivisionId = null): Collection
    {
        $subdivisions = Subdivision::query()
            ->active()
            ->when($subdivisionId, fn ($query) => $query->whereKey($subdivisionId))
            ->whereHas('division', fn ($query) => $query->active())
            ->with(['division', 'quotas' => fn ($query) => $query
                ->whereDate('period_start', '<=', $end)
                ->whereDate('period_end', '>=', $start)
                ->orderBy('period_start')])
            ->orderBy('name')
            ->get();

        $quotaIds = $subdivisions->flatMap(fn (Subdivision $subdivision) => $subdivision->quotas->pluck('id'));
        $filledByQuota = collect();

        if ($quotaIds->isNotEmpty()) {
            $filledByQuota = DB::table('subdivision_quotas as quotas')
                ->leftJoin('placements', function ($join) use ($excludePlacementId, $start, $end): void {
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

        return $subdivisions->map(function (Subdivision $subdivision) use ($filledByQuota, $start): Subdivision {
            $quota = $subdivision->quotas->first(fn (SubdivisionQuota $period) => $period->period_start->toDateString() <= $start);
            $windows = $subdivision->quotas->map(fn (SubdivisionQuota $period): array => [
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

    public function lockForSubdivisions(array $subdivisionIds): Collection
    {
        $ids = SubdivisionQuota::query()->whereIn('subdivision_id', $subdivisionIds)->orderBy('id')->pluck('id');

        return new Collection($ids->map(fn ($id) => SubdivisionQuota::query()->lockForUpdate()->find($id))->filter()->all());
    }

    /**
     * Check each quota window touched by the placement. A quota must exist on its start date.
     *
     * @param array<int, array{subdivision_id: int, start_date: string, end_date: string}> $planned
     */
    public function reserve(array $row, Collection $lockedQuotas, array &$planned, ?int $excludePlacementId = null): void
    {
        $start = $row['start_date'];
        $end = $row['end_date'];
        $periods = $lockedQuotas->filter(fn (SubdivisionQuota $quota) =>
            $quota->subdivision_id === (int) $row['subdivision_id']
            && $quota->period_start->toDateString() <= $end
            && $quota->period_end->toDateString() >= $start);

        if (! $periods->contains(fn (SubdivisionQuota $quota) => $quota->period_start->toDateString() <= $start)) {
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
                ->when($excludePlacementId, fn ($query) => $query->whereKeyNot($excludePlacementId))
                ->lockForUpdate()->get(['id'])->count();
            $inForm = count(array_filter($planned, fn (array $other) =>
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
