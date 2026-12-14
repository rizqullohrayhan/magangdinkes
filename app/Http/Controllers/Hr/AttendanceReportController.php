<?php

namespace App\Http\Controllers\Hr;

use App\DataTables\AttendanceReportDataTable;
use App\Models\Placement;
use App\Models\Subdivision;
use App\Services\AttendanceSummaryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\View\View;

/**
 * Provides SDMK attendance reporting using AttendanceReportDataTable and
 * AttendanceSummaryService.
 */
class AttendanceReportController
{
    /**
     * Render the attendance report filter page with validated date bounds and subdivision options.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @param AttendanceSummaryService $summary Injected summary service; the initial page only loads filters and subdivision choices.
     * @return View
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     */
    public function index(Request $request, AttendanceSummaryService $summary): View
    {
        $filters = $this->filters($request);

        return view('hr.attendance-report', ['filters' => $filters, 'subdivisions' => Subdivision::query()->orderBy('name')->get()]);
    }

    /**
     * Delegate scoped attendance report pagination and summary JSON to AttendanceReportDataTable.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @param AttendanceReportDataTable $table Scoped DataTables adapter that builds the response rows.
     * @param AttendanceSummaryService $summary Placement attendance calculator over the requested dates.
     * @return \Illuminate\Http\JsonResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException If the applicable Gate ability is denied.
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     */
    public function data(Request $request, AttendanceReportDataTable $table, AttendanceSummaryService $summary)
    {
        return $table->response($request, $summary);
    }

    /**
     * Resolve the requested overlapping placements, calculate summaries and return a UTF-8 CSV attachment.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @param AttendanceSummaryService $summary Placement attendance calculator over the requested dates.
     * @return \Illuminate\Http\Response
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     */
    public function export(Request $request, AttendanceSummaryService $summary)
    {
        $filters = $this->filters($request);
        $placements = $this->query($filters)->with(['intern.user', 'subdivision.division'])->get();
        $stats = $summary->forPlacements($placements, $filters['start'], $filters['end']);
        $csv = fopen('php://temp', 'r+');
        fputcsv($csv, ['Peserta', 'Sub-bidang', 'Mulai', 'Akhir', 'Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa', 'Persentase']);
        foreach ($placements as $p) {
            $s = $stats->get($p->id);
            fputcsv($csv, [$p->intern?->user?->name, $p->subdivision?->name, $p->start_date->toDateString(), $p->end_date->toDateString(), $s['present'], $s['late'], $s['permission'], $s['sick'], $s['absent'], $s['percentage'].'%']);
        }
        rewind($csv);
        $content = stream_get_contents($csv);
        fclose($csv);

        return Response::make($content, 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="rekap-kehadiran.csv"']);
    }

    /**
     * Validate date pairs and subdivision filters. Prefer period_start and period_end over start and end, with a year-to-date fallback.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @return array
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     */
    private function filters(Request $request): array
    {
        $v = $request->validate(['period_start' => ['nullable', 'date'], 'period_end' => ['nullable', 'date', 'after_or_equal:period_start'], 'start' => ['nullable', 'date'], 'end' => ['nullable', 'date', 'after_or_equal:start'], 'subdivision_id' => ['nullable', 'integer', 'exists:subdivisions,id'], 'search' => ['nullable', 'string', 'max:100']]);

        return ['start' => $v['period_start'] ?? $v['start'] ?? now()->startOfYear()->toDateString(), 'end' => $v['period_end'] ?? $v['end'] ?? now()->toDateString(), 'subdivision_id' => $v['subdivision_id'] ?? null, 'search' => $v['search'] ?? null];
    }

    /**
     * Build the overlapping-placement query with optional subdivision and intern-name filtering.
     *
     * @param array $filters Validated date bounds, subdivision ID and search text for this report.
     * @return \Illuminate\Database\Eloquent\Builder
     */
    private function query(array $filters)
    {
        return Placement::query()->countable()->whereDate('start_date', '<=', $filters['end'])->whereDate('end_date', '>=', $filters['start'])
            ->when($filters['subdivision_id'], /** Apply the filter for subdivision id. */ fn ($q, $id) => $q->where('subdivision_id', $id))
            ->when($filters['search'], /** Add an intern-name filter when search text is supplied. */ fn ($q, $s) => $q->whereHas('intern.user', /** Match the intern account name against the supplied substring. */ fn ($u) => $u->where('name', 'like', '%'.$s.'%')))->orderBy('start_date');
    }
}