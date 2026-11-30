<?php

namespace App\DataTables;

use App\Models\LeaveRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Yajra\DataTables\EloquentDataTable;

class InternLeaveDataTable extends ScopedDataTable
{
    public function query(Request $request): Builder
    {
        $internId = $request->user()->intern?->id;

        return LeaveRequest::query()->select(['id', 'placement_id', 'type', 'start_date', 'end_date', 'reason', 'attachment_path', 'status', 'note', 'created_at'])
            ->whereHas('placement', fn ($q) => $q->where('intern_id', $internId)->where('status', 'active'));
    }

    protected function configure(EloquentDataTable $table): EloquentDataTable
    {
        return $table->addColumn('period', fn (LeaveRequest $l) => $l->start_date?->translatedFormat('d M Y').' – '.$l->end_date?->translatedFormat('d M Y'))
            ->addColumn('type_label', fn (LeaveRequest $l) => $l->type->label())
            ->addColumn('attachment', fn (LeaveRequest $l) => '<a class="btn btn-sm btn-outline-primary" href="'.e(route('in.leaves.attachment', $l)).'">Unduh</a>');
    }

    protected function rawColumns(): array
    {
        return ['attachment'];
    }
}
