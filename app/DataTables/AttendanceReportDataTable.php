<?php

namespace App\DataTables;

use App\Models\Placement;
use App\Services\AttendanceSummaryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AttendanceReportDataTable
{
    public function response(Request $request, AttendanceSummaryService $summary)
    {
        Gate::authorize('viewAny', Placement::class);
        $filters = $request->validate([
            'period_start' => ['nullable', 'date'], 'period_end' => ['nullable', 'date', 'after_or_equal:period_start'],
            'subdivision_id' => ['nullable', 'integer', 'exists:subdivisions,id'], 'search' => ['nullable', 'array'], 'search.value' => ['nullable', 'string', 'max:100'],
        ]);
        $start = $filters['period_start'] ?? now()->startOfYear()->toDateString();
        $end = $filters['period_end'] ?? now()->toDateString();
        $base = Placement::query()->whereDate('start_date', '<=', $end)->whereDate('end_date', '>=', $start)
            ->when($filters['subdivision_id'] ?? null, fn ($q, $id) => $q->where('subdivision_id', $id));
        $total = (clone $base)->count();
        $search = data_get($filters, 'search.value');
        $query = (clone $base)->when($search, fn ($q, $term) => $q->whereHas('intern.user', fn ($u) => $u->where('name', 'like', "%{$term}%")));
        $filtered = (clone $query)->count();
        $sorts = ['intern.user.name' => 'intern_id', 'subdivision.name' => 'subdivision_id', 'start_date' => 'start_date', 'end_date' => 'end_date'];
        $sortIndex = (int) $request->input('order.0.column', 2);
        $sortName = $request->input("columns.{$sortIndex}.name", 'start_date');
        $sort = $sorts[$sortName] ?? 'start_date';
        $direction = $request->input('order.0.dir') === 'desc' ? 'desc' : 'asc';
        $rows = $query->with(['intern.user:id,name', 'subdivision:id,name,division_id', 'subdivision.division:id,name'])
            ->orderBy($sort, $direction)->offset(max(0, (int) $request->input('start', 0)))->limit(min(100, max(1, (int) $request->input('length', 10))))->get();
        $counts = $summary->forPlacements($rows, $start, $end);
        $data = $rows->map(fn ($p) => ['intern' => $p->intern?->user?->name, 'subdivision' => $p->subdivision?->name, 'start_date' => $p->start_date->translatedFormat('d M Y'), 'end_date' => $p->end_date->translatedFormat('d M Y'), ...($counts->get($p->id) ?? [])])->values();

        return response()->json(['draw' => (int) $request->input('draw', 1), 'recordsTotal' => $total, 'recordsFiltered' => $filtered, 'data' => $data]);
    }
}
