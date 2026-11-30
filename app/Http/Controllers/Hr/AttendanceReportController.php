<?php

namespace App\Http\Controllers\Hr;

use App\DataTables\AttendanceReportDataTable;
use App\Models\Placement;
use App\Models\Subdivision;
use App\Services\AttendanceSummaryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\View\View;

class AttendanceReportController
{
    public function index(Request $request, AttendanceSummaryService $summary): View
    {
        $filters = $this->filters($request);

        return view('hr.attendance-report', ['filters' => $filters, 'subdivisions' => Subdivision::query()->orderBy('name')->get()]);
    }

    public function data(Request $request, AttendanceReportDataTable $table, AttendanceSummaryService $summary)
    {
        return $table->response($request, $summary);
    }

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

    private function filters(Request $request): array
    {
        $v = $request->validate(['period_start' => ['nullable', 'date'], 'period_end' => ['nullable', 'date', 'after_or_equal:period_start'], 'start' => ['nullable', 'date'], 'end' => ['nullable', 'date', 'after_or_equal:start'], 'subdivision_id' => ['nullable', 'integer', 'exists:subdivisions,id'], 'search' => ['nullable', 'string', 'max:100']]);

        return ['start' => $v['period_start'] ?? $v['start'] ?? now()->startOfYear()->toDateString(), 'end' => $v['period_end'] ?? $v['end'] ?? now()->toDateString(), 'subdivision_id' => $v['subdivision_id'] ?? null, 'search' => $v['search'] ?? null];
    }

    private function query(array $filters)
    {
        return Placement::query()->whereDate('start_date', '<=', $filters['end'])->whereDate('end_date', '>=', $filters['start'])
            ->when($filters['subdivision_id'], fn ($q, $id) => $q->where('subdivision_id', $id))
            ->when($filters['search'], fn ($q, $s) => $q->whereHas('intern.user', fn ($u) => $u->where('name', 'like', '%'.$s.'%')))->orderBy('start_date');
    }
}
