<?php

namespace App\DataTables;

use App\Models\ActivityLog;
use App\Models\Placement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Yajra\DataTables\EloquentDataTable;

/** Supplies submitted activity logs for the supervisor validation queue. */
class SupervisorActivityLogDataTable extends ScopedDataTable
{
    /**
     * Return logs in submitted status for active placements assigned to the supervisor. Return an empty
     * query when the profile is missing.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @return Builder
     */
    public function query(Request $request): Builder
    {
        $supervisorId = $request->user()->supervisor?->id;
        if ($supervisorId === null) {
            return ActivityLog::query()->whereRaw('1 = 0');
        }

        return ActivityLog::query()->select(['id', 'placement_id', 'date', 'start_time', 'end_time', 'description', 'task_id', 'status', 'supervisor_note', 'created_at'])
            ->whereNot('status', 'draft')
            ->whereIn('placement_id', Placement::query()->active()->where('supervisor_id', $supervisorId)->select('id'))
            ->with(['placement.intern.user:id,name', 'task:id,title']);
    }

    /**
     * Display the intern, task, date and time range, render review actions and search by intern name.
     *
     * @param EloquentDataTable $table Scoped DataTables adapter that builds the response rows.
     * @return EloquentDataTable
     */
    protected function configure(EloquentDataTable $table): EloquentDataTable
    {
        return $table->addColumn('intern_name', /** Resolve intern name for the table row. */ fn (ActivityLog $log) => $log->placement?->intern?->user?->name)
            ->editColumn('date', /** Format date for the table. */ fn (ActivityLog $log) => $log->date?->translatedFormat('d M Y'))
            ->addColumn('time', /** Format the start and end clock times for display. */ fn (ActivityLog $log) => substr((string) $log->start_time, 0, 5).'–'.substr((string) $log->end_time, 0, 5))
            ->addColumn('task_title', /** Resolve task title for the table row. */ fn (ActivityLog $log) => $log->task?->title ?? '—')
            ->addColumn('actions', 
                /** Render row actions for the current screen. */ 
                fn (ActivityLog $log) => ($log->status?->value === 'submitted') ? view('sv.partials.activity-log-action', compact('log'))->render() : null
            )
            ->orderColumn('intern_name', 'placement_id $1')
            ->filterColumn('intern_name', /** Apply search to the related intern name column. */ fn ($q, $keyword) => $q->whereHas('placement.intern.user', /** Apply the search keyword through placement.intern.user. */ fn ($u) => $u->where('name', 'like', "%{$keyword}%")));
    }

    /**
     * Allow the rendered review actions to contain HTML.
     *
     * @return list<string>
     */
    protected function rawColumns(): array
    {
        return ['actions'];
    }
}
