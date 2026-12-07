<?php

namespace App\DataTables;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Yajra\DataTables\EloquentDataTable;

/** Supplies activity logs and row actions for the intern's active placements. */
class InternActivityLogDataTable extends ScopedDataTable
{
    /**
     * Scope activity logs to active placements owned by the intern, and load linked task data.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @return Builder
     */
    public function query(Request $request): Builder
    {
        $internId = $request->user()->intern?->id;

        return ActivityLog::query()->select(['id', 'placement_id', 'date', 'start_time', 'end_time', 'description', 'task_id', 'status', 'supervisor_note', 'created_at'])
            ->whereHas('placement', /** Scope rows to the intern and require an active placement. */ fn ($q) => $q->where('intern_id', $internId)->where('status', 'active'))
            ->with([
                'task:id,title',
                'placement:id,start_date,end_date',
                'placement.tasks:id,assigned_to,title',
            ]);
    }

    /**
     * Display localized date, time range and task title, with row actions reflecting the log state.
     *
     * @param EloquentDataTable $table Scoped DataTables adapter that builds the response rows.
     * @return EloquentDataTable
     */
    protected function configure(EloquentDataTable $table): EloquentDataTable
    {
        return $table->editColumn('date', /** Format date for the table. */ fn (ActivityLog $log) => $log->date?->translatedFormat('d M Y'))
            ->addColumn('time', /** Format the start and end clock times for display. */ fn (ActivityLog $log) => substr((string) $log->start_time, 0, 5).'–'.substr((string) $log->end_time, 0, 5))
            ->addColumn('task_title', /** Resolve task title for the table row. */ fn (ActivityLog $log) => $log->task?->title ?? '—')
            ->addColumn('actions', /** Render row actions for the current screen. */ fn (ActivityLog $log) => view('in.partials.activity-log-actions', [
                'log' => $log,
                'placement' => $log->placement,
                'tasks' => $log->placement->tasks,
            ])->render())
            ->removeColumn('placement');
    }

    /**
     * Allow the rendered log actions to contain HTML.
     *
     * @return list<string>
     */
    protected function rawColumns(): array
    {
        return ['actions'];
    }
}
