<?php

namespace App\DataTables;

use App\Models\Attendance;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Yajra\DataTables\EloquentDataTable;

/** Supplies correctable attendance rows for the intern portal. */
class InternCorrectionDataTable extends ScopedDataTable
{
    /**
     * List the intern's active-placement attendance that has a check-in timestamp.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @return Builder
     */
    public function query(Request $request): Builder
    {
        $internId = $request->user()->intern?->id;

        return Attendance::query()->select(['id', 'placement_id', 'date', 'check_in_at', 'check_out_at', 'status'])
            ->whereNotNull('check_in_at')->whereHas('placement', /** Scope rows to the intern and require an active placement. */ fn ($q) => $q->where('intern_id', $internId)->where('status', 'active'))
            ->with('corrections:id,attendance_id,reason,proposed_check_in_at,proposed_check_out_at,status,note');
    }

    /**
     * Render recorded arrival and departure times and the correction request form.
     *
     * @param EloquentDataTable $table Scoped DataTables adapter that builds the response rows.
     * @return EloquentDataTable
     */
    protected function configure(EloquentDataTable $table): EloquentDataTable
    {
        return $table->editColumn('date', /** Format date for the table. */ fn (Attendance $a) => $a->date?->translatedFormat('d M Y'))
            ->addColumn('times', /** Resolve times for the table row. */ fn (Attendance $a) => $a->check_in_at?->format('H:i').' / '.$a->check_out_at?->format('H:i'))
            ->addColumn('correction_form', /** Render the form for proposing attendance corrections. */ fn (Attendance $a) => view('in.partials.correction-cell', ['attendance' => $a])->render());
    }

    /**
     * Allow the correction form partial to render as HTML.
     *
     * @return list<string>
     */
    protected function rawColumns(): array
    {
        return ['correction_form'];
    }
}
