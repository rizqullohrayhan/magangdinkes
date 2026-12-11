<?php

namespace App\DataTables;

use App\Models\LeaveRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Yajra\DataTables\EloquentDataTable;

/** Supplies permission and sick leave records for the intern's active placements. */
class InternLeaveDataTable extends ScopedDataTable
{
    /**
     * Scope leave requests to active placements owned by the intern.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @return Builder
     */
    public function query(Request $request): Builder
    {
        $internId = $request->user()->intern?->id;

        return LeaveRequest::query()->select(['id', 'placement_id', 'type', 'start_date', 'end_date', 'reason', 'attachment_path', 'status', 'note', 'created_at'])
            ->whereHas('placement', /** Scope rows to the intern and require an active placement. */ fn ($q) => $q->where('intern_id', $internId)->where('status', 'active'));
    }

    /**
     * Show localized dates, leave type and the authorized attachment route.
     *
     * @param EloquentDataTable $table Scoped DataTables adapter that builds the response rows.
     * @return EloquentDataTable
     */
    protected function configure(EloquentDataTable $table): EloquentDataTable
    {
        return $table->addColumn('period', /** Format the inclusive start and end dates for display. */ fn (LeaveRequest $l) => $l->start_date?->translatedFormat('d M Y').' – '.$l->end_date?->translatedFormat('d M Y'))
            ->addColumn('type_label', /** Display the localized leave type label. */ fn (LeaveRequest $l) => $l->type->label())
            ->addColumn('attachment', /** Link to preview a private PDF or download an image attachment. */ fn (LeaveRequest $leave) => '<a class="btn btn-sm btn-outline-primary" href="'.e(route('in.leaves.attachment', $leave)).'"'
                .($leave->hasPdfAttachment() ? ' target="_blank" rel="noopener">Lihat PDF' : '>Unduh').'</a>');
    }

    /**
     * Allow the attachment link to render as HTML.
     *
     * @return list<string>
     */
    protected function rawColumns(): array
    {
        return ['attachment'];
    }
}
