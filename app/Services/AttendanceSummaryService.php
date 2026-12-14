<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Placement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Builds per-placement attendance summaries for reporting and certificate eligibility using
 * configured weekdays and AttendancePercentageCalculator.
 */
class AttendanceSummaryService
{
    /**
     * Bind weekday settings and the percentage calculation used for reporting.
     *
     * @param AttendancePercentageCalculator $calculator Percentage calculation for placement attendance totals.
     * @param SettingService $settings Source of persisted workflow settings.
     */
    public function __construct(
        private readonly AttendancePercentageCalculator $calculator,
        private readonly SettingService $settings,
    ) {}

    /**
     * Exclude cancelled placements, batch-count approvals, intersect displayed dates with each placement and today,
     * and derive absent days and percentage. Approved outside-radius counts as present. The grouped
     * counts use the date bounds shared by the whole batch.
     *
     * @param Collection<int, Placement> $placements Placements to include in the batched attendance summary.
     * @param string|null $requestedStart Optional requested lower date bound in YYYY-MM-DD format.
     * @param string|null $requestedEnd Optional requested upper date bound in YYYY-MM-DD format.
     * @return Collection<int, array{present:int,late:int,permission:int,sick:int,absent:int,working_days:int,percentage:float,period_start:?string,period_end:?string}>
     * @see AttendancePercentageCalculator::calculate()
     */
    public function forPlacements(Collection $placements, ?string $requestedStart = null, ?string $requestedEnd = null): Collection
    {
        $placements = $placements->reject(fn (Placement $placement) => $placement->status === \App\Enums\PlacementStatus::CANCELLED);
        if ($placements->isEmpty()) {
            return collect();
        }

        $today = now()->toDateString();
        $startBound = $requestedStart ?? $placements->min(/** Find the earliest placement start for the common query bound. */ fn (Placement $p) => $p->start_date->toDateString());
        $endBound = min($requestedEnd ?? $today, $today);
        $counts = Attendance::query()
            ->whereIn('placement_id', $placements->map(/** Build the numeric placement keys for the grouped attendance query. */ fn (Placement $placement): int => (int) $placement->getKey())->all())
            ->whereDate('date', '>=', $startBound)
            ->whereDate('date', '<=', $endBound)
            ->selectRaw('placement_id, status, approval_status, COUNT(*) as total')
            ->groupBy('placement_id', 'status', 'approval_status')
            ->toBase()->get()
            ->groupBy('placement_id');

        $workingDays = $this->settings->getArray('working_days', ['1', '2', '3', '4', '5']);

        return $placements->mapWithKeys(/** Derive date bounds, workdays and attendance aggregates for each placement. */ function (Placement $placement) use ($counts, $requestedStart, $requestedEnd, $today, $workingDays): array {
            $start = max($placement->start_date->toDateString(), $requestedStart ?? $placement->start_date->toDateString());
            $end = min($placement->end_date->toDateString(), $requestedEnd ?? $today, $today);
            $workdayCount = $start <= $end ? $this->countWorkingDays($start, $end, $workingDays) : 0;
            $present = 0;
            $late = 0;
            $permission = 0;
            $sick = 0;

            foreach ($counts->get($placement->id, collect()) as $count) {
                $total = (int) $count->total;
                switch ($count->status) {
                    case AttendanceStatus::PRESENT->value: $present += $total;
                        break;
                    case AttendanceStatus::OUTSIDERADIUS->value:
                        if ($count->approval_status === ApprovalStatus::APPROVED->value) {
                            $present += $total;
                        }
                        break;
                    case AttendanceStatus::LATE->value: $late += $total;
                        break;
                    case AttendanceStatus::PERMISSION->value: $permission += $total;
                        break;
                    case AttendanceStatus::SICK->value: $sick += $total;
                        break;
                }
            }

            $absent = max(0, $workdayCount - $permission - $sick - $present - $late);

            return [$placement->id => [
                'present' => $present,
                'late' => $late,
                'permission' => $permission,
                'sick' => $sick,
                'absent' => $absent,
                'working_days' => $workdayCount,
                'percentage' => $this->calculator->calculate($present, $late, $workdayCount, $permission, $sick),
                'period_start' => $start <= $end ? $start : null,
                'period_end' => $start <= $end ? $end : null,
            ]];
        });
    }

    /**
     * Count configured ISO weekdays between both inclusive date endpoints.
     *
     * @param string $start Inclusive start date in YYYY-MM-DD format.
     * @param string $end Inclusive end date in YYYY-MM-DD format.
     * @param array<int, string> $workingDays Allowed ISO weekday numbers represented as strings.
     * @return int
     */
    private function countWorkingDays(string $start, string $end, array $workingDays): int
    {
        $count = 0;
        $date = Carbon::parse($start)->startOfDay();
        $lastDate = Carbon::parse($end)->startOfDay();

        while ($date->lte($lastDate)) {
            if (in_array((string) $date->isoWeekday(), $workingDays, true)) {
                $count++;
            }
            $date->addDay();
        }

        return $count;
    }
}
