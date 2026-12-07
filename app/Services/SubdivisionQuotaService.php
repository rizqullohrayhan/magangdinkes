<?php

namespace App\Services;

use App\Models\Placement;
use App\Models\Subdivision;
use App\Models\SubdivisionQuota;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/** Calculates concurrent placement usage and serializes quota reservations. */
class SubdivisionQuotaService
{
    /** Return remaining slots across the requested inclusive date range. */
    public function remainingForPeriod(int $subdivisionId, string $start, string $end, ?int $excludePlacementId = null): int
    {
        return (int) $this->options($start, $end, $excludePlacementId, $subdivisionId)->first()?->period_remaining;
    }

    /** Load subdivision availability using a single batched placement query. */
    public function options(string $start, string $end, ?int $excludePlacementId = null, ?int $subdivisionId = null): Collection
    {
        $subdivisions = Subdivision::query()->active()
            ->when($subdivisionId, /** Restrict results to the selected subdivision. */ fn ($query) => $query->whereKey($subdivisionId))
            ->whereHas('division', /** Exclude inactive divisions. */ fn ($query) => $query->active())
            ->with(['division', 'quotas'])->orderBy('name')->get();

        $placements = $this->activePlacements($start, $end, $excludePlacementId)
            ->whereIn('subdivision_id', $subdivisions->modelKeys())
            ->get(['subdivision_id', 'start_date', 'end_date'])->groupBy('subdivision_id');

        foreach ($subdivisions as $subdivision) {
            $quota = $subdivision->quotas->first();
            $changes = $this->usageChanges($placements->get($subdivision->id, []), $start, $end);
            $filled = $this->peakUsage($changes);
            $subdivision->setAttribute('period_quota', $quota?->quota ?? 0);
            $subdivision->setAttribute('period_filled', $filled);
            $subdivision->setAttribute('period_remaining', max(0, ($quota?->quota ?? 0) - $filled));
            $subdivision->setAttribute('has_period_quota', $quota !== null);
            $subdivision->setAttribute('usage_changes', $changes);
        }

        return $subdivisions;
    }

    /** Lock subdivision rows in ID order within the caller's transaction, including those without quotas. */
    public function lockForSubdivisions(array $subdivisionIds): Collection
    {
        Subdivision::query()->whereKey($subdivisionIds)->orderBy('id')->lockForUpdate()->get(['id']);

        return SubdivisionQuota::query()->whereIn('subdivision_id', $subdivisionIds)->lockForUpdate()->get();
    }

    /**
     * Include earlier candidates from the same batch when checking and reserving a slot.
     *
     * @throws ValidationException If the subdivision has no quota or the placement exceeds capacity.
     */
    public function reserve(array $row, Collection $lockedQuotas, array &$planned, ?int $excludePlacementId = null): void
    {
        $subdivisionId = (int) $row['subdivision_id'];
        $quota = $lockedQuotas->firstWhere('subdivision_id', $subdivisionId);
        if ($quota === null) {
            throw ValidationException::withMessages(['subdivision_id' => 'Kuota sub-bidang belum tersedia.']);
        }

        $start = $row['start_date'];
        $end = $row['end_date'];
        $placements = $this->activePlacements($start, $end, $excludePlacementId)
            ->where('subdivision_id', $subdivisionId)->lockForUpdate()->get(['start_date', 'end_date']);
        $reservations = array_filter($planned, /** Keep reservations for this subdivision. */ fn (array $other) =>
            (int) $other['subdivision_id'] === $subdivisionId);

        if ($this->peakUsage($this->usageChanges([...$placements, ...$reservations], $start, $end)) >= $quota->quota) {
            throw ValidationException::withMessages(['subdivision_id' => 'Kuota sub-bidang penuh untuk jadwal magang ini (sisa 0).']);
        }

        $planned[] = $row;
    }

    /**
     * Protect active placements scheduled today or later when changing the quota.
     *
     * @throws ValidationException If peak usage exceeds the proposed capacity.
     */
    public function assertQuotaNotBelowUsage(SubdivisionQuota $quota): void
    {
        $today = now()->toDateString();
        $placements = $this->activePlacements($today)
            ->where('subdivision_id', $quota->subdivision_id)->lockForUpdate()->get(['start_date', 'end_date']);
        $filled = $this->peakUsage($this->usageChanges($placements, $today));

        if ($quota->quota < $filled) {
            throw ValidationException::withMessages(['quota' => "Kuota tidak boleh kurang dari {$filled} penempatan aktif pada hari yang sama."]);
        }
    }

    /** Select active placements whose dates intersect the requested range. */
    private function activePlacements(string $start, ?string $end = null, ?int $excludePlacementId = null): Builder
    {
        $query = Placement::query()->active()->whereDate('end_date', '>=', $start);
        if ($end !== null) {
            $query->whereDate('start_date', '<=', $end);
        }
        if ($excludePlacementId !== null) {
            $query->whereKeyNot($excludePlacementId);
        }

        return $query;
    }

    /**
     * Build daily changes in occupancy using inclusive placement dates.
     *
     * @return array<string, int>
     */
    private function usageChanges(iterable $placements, string $start, ?string $end = null): array
    {
        $changes = [];
        foreach ($placements as $placement) {
            $firstDay = max($start, Carbon::parse($placement['start_date'])->toDateString());
            $lastDay = Carbon::parse($placement['end_date'])->toDateString();
            if ($end !== null) {
                $lastDay = min($end, $lastDay);
            }
            if ($firstDay > $lastDay) {
                continue;
            }

            $afterEnd = Carbon::parse($lastDay)->addDay()->toDateString();
            $changes[$firstDay] = ($changes[$firstDay] ?? 0) + 1;
            $changes[$afterEnd] = ($changes[$afterEnd] ?? 0) - 1;
        }

        ksort($changes);

        return $changes;
    }

    /**
     * Find the maximum simultaneous occupancy across ordered date changes.
     *
     * @param array<string, int> $changes Daily changes keyed by ascending ISO date.
     * @return int
     */
    private function peakUsage(array $changes): int
    {
        $active = 0;
        $peak = 0;
        foreach ($changes as $change) {
            $active += $change;
            $peak = max($peak, $active);
        }

        return $peak;
    }
}
