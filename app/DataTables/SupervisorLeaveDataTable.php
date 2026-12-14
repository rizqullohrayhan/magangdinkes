<?php

namespace App\DataTables;

use App\Enums\ApprovalStatus;
use App\Models\LeaveRequest;
use App\Models\Placement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Yajra\DataTables\EloquentDataTable;

/** Supplies pending leave for the supervisor review queue. */
class SupervisorLeaveDataTable extends ScopedDataTable
{
    /**
     * Return pending leave for active placements assigned to the supervisor. Return an empty query without
     * a supervisor profile.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @return Builder
     */
    public function query(Request $request): Builder
    {
        $supervisorId = $request->user()->supervisor?->id;
        if ($supervisorId === null) {
            return LeaveRequest::query()->whereRaw('1 = 0');
        }

        return LeaveRequest::query()->select(['id', 'placement_id', 'type', 'start_date', 'end_date', 'reason', 'attachment_path', 'status', 'created_at'])
            // ->where('status', 'pending')
            ->whereIn('placement_id', Placement::query()->active()->where('supervisor_id', $supervisorId)->select('id'))
            ->with('placement.intern.user:id,name');
    }

    /**
     * Display leave type, period, intern and attachment link. Render review actions and support
     * intern-name filtering.
     *
     * @param EloquentDataTable $table Scoped DataTables adapter that builds the response rows.
     * @return EloquentDataTable
     */
    protected function configure(EloquentDataTable $table): EloquentDataTable
    {
        return $table->addColumn('intern_name', /** Resolve intern name for the table row. */ fn (LeaveRequest $l) => $l->placement?->intern?->user?->name)
            ->addColumn('type_label', /** Display the localized leave type label. */ fn (LeaveRequest $l) => $l->type->label())
            ->addColumn('period', /** Format the inclusive start and end dates for display. */ fn (LeaveRequest $l) => $l->start_date?->translatedFormat('d M Y').' – '.$l->end_date?->translatedFormat('d M Y'))
            ->addColumn('attachment', /** Link to preview a private PDF or download an image attachment. */ fn (LeaveRequest $leave) => '<a href="'.e(route('sv.approvals.leave-attachment', $leave)).'"'
                .($leave->hasPdfAttachment() ? ' target="_blank" rel="noopener">Lihat PDF' : '>Unduh lampiran').'</a>')
            ->addColumn('actions', 
                /** Render row actions for the current screen. */ 
                fn (LeaveRequest $l) => ($l->status?->value === ApprovalStatus::PENDING->value) ? view('sv.partials.approval-action', ['route' => route('sv.approvals.leave', $l), 'id' => 'leave-'.$l->id])->render() : null
            )
            ->orderColumn('intern_name', 'placement_id $1')
            ->filterColumn('intern_name', /** Apply search to the related intern name column. */ fn ($q, $keyword) => $q->whereHas('placement.intern.user', /** Apply the search keyword through placement.intern.user. */ fn ($u) => $u->where('name', 'like', "%{$keyword}%")));
    }

    /**
     * Allow the rendered leave actions to contain HTML.
     *
     * @return list<string>
     */
    protected function rawColumns(): array
    {
        return ['attachment', 'actions'];
    }
}
