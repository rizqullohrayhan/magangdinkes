<?php

namespace App\DataTables;

use App\Models\Attendance;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Yajra\DataTables\EloquentDataTable;

class InternCorrectionDataTable extends ScopedDataTable
{
    public function query(Request $request): Builder
    {
        $internId = $request->user()->intern?->id;

        return Attendance::query()->select(['id', 'placement_id', 'date', 'check_in_at', 'check_out_at', 'status'])
            ->whereNotNull('check_in_at')->whereHas('placement', fn ($q) => $q->where('intern_id', $internId)->where('status', 'active'))
            ->with('corrections:id,attendance_id,reason,proposed_check_in_at,proposed_check_out_at,status,note');
    }

    protected function configure(EloquentDataTable $table): EloquentDataTable
    {
        return $table->editColumn('date', fn (Attendance $a) => $a->date?->translatedFormat('d M Y'))
            ->addColumn('times', fn (Attendance $a) => $a->check_in_at?->format('H:i').' / '.$a->check_out_at?->format('H:i'))
            ->addColumn('correction_form', fn (Attendance $a) => view('in.partials.correction-cell', ['attendance' => $a])->render());
    }

    protected function rawColumns(): array
    {
        return ['correction_form'];
    }
}
