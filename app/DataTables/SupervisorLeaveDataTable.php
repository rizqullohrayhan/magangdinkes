<?php

namespace App\DataTables;

use App\Models\LeaveRequest;
use App\Models\Placement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Yajra\DataTables\EloquentDataTable;

class SupervisorLeaveDataTable extends ScopedDataTable
{
    public function query(Request $request): Builder
    {
        $supervisorId = $request->user()->supervisor?->id;
        if ($supervisorId === null) {
            return LeaveRequest::query()->whereRaw('1 = 0');
        }

        return LeaveRequest::query()->select(['id', 'placement_id', 'type', 'start_date', 'end_date', 'reason', 'attachment_path', 'status', 'created_at'])
            ->where('status', 'pending')->whereIn('placement_id', Placement::query()->active()->where('supervisor_id', $supervisorId)->select('id'))
            ->with('placement.intern.user:id,name');
    }

    protected function configure(EloquentDataTable $table): EloquentDataTable
    {
        return $table->addColumn('intern_name', fn (LeaveRequest $l) => $l->placement?->intern?->user?->name)
            ->addColumn('type_label', fn (LeaveRequest $l) => $l->type->label())
            ->addColumn('period', fn (LeaveRequest $l) => $l->start_date?->translatedFormat('d M Y').' – '.$l->end_date?->translatedFormat('d M Y'))
            ->addColumn('attachment', fn (LeaveRequest $l) => '<a href="'.e(route('sv.approvals.leave-attachment', $l)).'">Unduh lampiran</a>')
            ->addColumn('actions', fn (LeaveRequest $l) => view('sv.partials.approval-action', ['route' => route('sv.approvals.leave', $l), 'id' => 'leave-'.$l->id])->render())
            ->orderColumn('intern_name', 'placement_id $1')
            ->filterColumn('intern_name', fn ($q, $keyword) => $q->whereHas('placement.intern.user', fn ($u) => $u->where('name', 'like', "%{$keyword}%")));
    }

    protected function rawColumns(): array
    {
        return ['attachment', 'actions'];
    }
}
