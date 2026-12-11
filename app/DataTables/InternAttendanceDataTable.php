<?php

namespace App\DataTables;

use App\Models\Attendance;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Yajra\DataTables\EloquentDataTable;

/**
 * Supplies the intern portal's attendance history for active placements owned by the requesting
 * intern.
 */
class InternAttendanceDataTable extends ScopedDataTable
{
    /**
     * Build attendance rows for the authenticated intern's active placements.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @return Builder
     */
    public function query(Request $request): Builder
    {
        $internId = $request->user()->intern?->id;

        return Attendance::query()->select(['id', 'placement_id', 'date', 'check_in_at', 'check_out_at', 'check_in_photo', 'check_out_photo', 'status', 'approval_status', 'check_in_distance_m', 'radius_snapshot_m'])
            ->whereHas('placement', /** Scope rows to the intern and require an active placement. */ fn ($q) => $q->where('intern_id', $internId)->where('status', 'active'))
            ->with('placement:id,intern_id');
    }

    /**
     * Format the date and times in the application timezone, display distance versus saved radius, and
     * render private photo download links.
     *
     * @param EloquentDataTable $table Scoped DataTables adapter that builds the response rows.
     * @return EloquentDataTable
     */
    protected function configure(EloquentDataTable $table): EloquentDataTable
    {
        return $table->editColumn('date', /** Format date for the table. */ fn (Attendance $a) => $a->date?->timezone(config('app.timezone'))->translatedFormat('d M Y'))
            ->editColumn('check_in_at', /** Format check in at for the table. */ fn (Attendance $a) => $a->check_in_at?->timezone(config('app.timezone'))->format('H:i') ?? '—')
            ->editColumn('check_out_at', /** Format check out at for the table. */ fn (Attendance $a) => $a->check_out_at?->timezone(config('app.timezone'))->format('H:i') ?? '—')
            ->addColumn('distance', /** Show the check-in distance and saved radius in meters. */ fn (Attendance $a) => ($a->check_in_distance_m ?? '—').' m / '.($a->radius_snapshot_m ?? '—').' m')
            ->addColumn('photos', /** Render links to the private attendance photos. */ fn (Attendance $a) => view('in.partials.attendance-photos', compact('a'))->render());
    }

    /**
     * Allow rendered photo link markup in the photos column.
     *
     * @return list<string>
     */
    protected function rawColumns(): array
    {
        return ['photos'];
    }
}
