<?php

namespace App\DataTables;

use App\Models\Placement;
use App\Services\AttendanceSummaryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Paginates placement attendance summaries for the SDMK data endpoint. */
class AttendanceReportDataTable
{
    /**
     * Authorize placement listing, validate report filters and paginate overlapping placements with up to
     * 100 rows. Map the displayed intern and subdivision columns to foreign-key ordering, count totals before and after intern-name search and
     * summarize only the returned placements.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @param AttendanceSummaryService $summary Placement attendance calculator over the requested dates.
     * @return \Illuminate\Http\JsonResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     */
    public function response(Request $request, AttendanceSummaryService $summary)
    {
        Gate::authorize('viewAny', Placement::class);
        $filters = $request->validate([
            'period_start' => ['nullable', 'date'], 'period_end' => ['nullable', 'date', 'after_or_equal:period_start'],
            'subdivision_id' => ['nullable', 'integer', 'exists:subdivisions,id'], 'search' => ['nullable', 'array'], 'search.value' => ['nullable', 'string', 'max:100'],
        ]);
        $start = $filters['period_start'] ?? now()->startOfYear()->toDateString();
        $end = $filters['period_end'] ?? now()->toDateString();
        $base = Placement::query()->countable()->whereDate('start_date', '<=', $end)->whereDate('end_date', '>=', $start)
            ->when($filters['subdivision_id'] ?? null, /** Restrict placements to the requested subdivision. */ fn ($q, $id) => $q->where('subdivision_id', $id));
        $total = (clone $base)->count();
        $search = data_get($filters, 'search.value');
        $query = (clone $base)->when($search, /** Apply a nonempty participant search. */ fn ($q, $term) => $q->whereHas('intern.user', /** Match the linked intern account name. */ fn ($u) => $u->where('name', 'like', "%{$term}%")));
        $filtered = (clone $query)->count();
        $sorts = ['intern.user.name' => 'intern_id', 'subdivision.name' => 'subdivision_id', 'start_date' => 'start_date', 'end_date' => 'end_date'];
        $sortIndex = (int) $request->input('order.0.column', 2);
        $sortName = $request->input("columns.{$sortIndex}.name", 'start_date');
        $sort = $sorts[$sortName] ?? 'start_date';
        $direction = $request->input('order.0.dir') === 'desc' ? 'desc' : 'asc';
        $rows = $query->with(['intern.user:id,name', 'subdivision:id,name,division_id', 'subdivision.division:id,name'])
            ->orderBy($sort, $direction)->offset(max(0, (int) $request->input('start', 0)))->limit(min(100, max(1, (int) $request->input('length', 10))))->get();
        $counts = $summary->forPlacements($rows, $start, $end);
        $data = $rows->map(/** Merge placement display fields with the calculated attendance summary. */ fn ($p) => ['intern' => $p->intern?->user?->name, 'subdivision' => $p->subdivision?->name, 'start_date' => $p->start_date->translatedFormat('d M Y'), 'end_date' => $p->end_date->translatedFormat('d M Y'), ...($counts->get($p->id) ?? [])])->values();

        return response()->json(['draw' => (int) $request->input('draw', 1), 'recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $data]);
    }
}
