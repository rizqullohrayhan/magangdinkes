<?php

namespace App\DataTables;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Yajra\DataTables\EloquentDataTable;

class InternActivityLogDataTable extends ScopedDataTable
{
    public function query(Request $request): Builder
    {
        $internId = $request->user()->intern?->id;

        return ActivityLog::query()->select(['id', 'placement_id', 'date', 'start_time', 'end_time', 'description', 'task_id', 'status', 'supervisor_note', 'created_at'])
            ->whereHas('placement', fn ($q) => $q->where('intern_id', $internId)->where('status', 'active'))
            ->with([
                'task:id,title',
                'placement:id,start_date,end_date',
                'placement.tasks:id,assigned_to,title',
            ]);
    }

    protected function configure(EloquentDataTable $table): EloquentDataTable
    {
        return $table->editColumn('date', fn (ActivityLog $log) => $log->date?->translatedFormat('d M Y'))
            ->addColumn('time', fn (ActivityLog $log) => substr((string) $log->start_time, 0, 5).'–'.substr((string) $log->end_time, 0, 5))
            ->addColumn('task_title', fn (ActivityLog $log) => $log->task?->title ?? '—')
            ->addColumn('actions', fn (ActivityLog $log) => view('in.partials.activity-log-actions', [
                'log' => $log,
                'placement' => $log->placement,
                'tasks' => $log->placement->tasks,
            ])->render())
            ->removeColumn('placement');
    }

    protected function rawColumns(): array
    {
        return ['actions'];
    }
}
