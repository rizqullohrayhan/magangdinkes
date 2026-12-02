<?php

namespace App\DataTables;

use App\Enums\ActivityLogStatus;
use App\Enums\ApprovalStatus;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\LeaveRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Facades\DataTables;

abstract class ScopedDataTable
{
    abstract public function query(Request $request): Builder;

    public function response(Request $request)
    {
        $table = DataTables::eloquent($this->query($request))
            ->addColumn('select_checkbox', function (Model $model): string {
                $placement = $model instanceof AttendanceCorrection ? $model->attendance?->placement : ($model instanceof Attendance ? $model->placement : $model->placement ?? null);
                $name = $placement?->intern?->user?->name ?? 'data '.$model->getKey();
                $canSelect = match (true) {
                    $model instanceof ActivityLog => $model->status === ActivityLogStatus::SUBMITTED,
                    $model instanceof Attendance => $model->approval_status === ApprovalStatus::PENDING,
                    $model instanceof AttendanceCorrection, $model instanceof LeaveRequest => $model->status === ApprovalStatus::PENDING,
                    default => true,
                };

                return $canSelect
                    ? '<input type="checkbox" class="form-check-input" data-row-select value="'.e((string) $model->getKey()).'" aria-label="Pilih '.e($name).'">'
                    : '<input type="checkbox" class="form-check-input" disabled aria-label="Data '.e($name).' tidak dapat diproses">';
            })
            ->addColumn('status_badge', function (Model $model): string {
                $status = $model->getAttribute('status');

                return $status instanceof \BackedEnum ? view('components.badge', ['status' => $status])->render() : e((string) $status);
            })
            ->addColumn('approval_status_badge', function (Model $model): string {
                $status = $model->getAttribute('approval_status');

                return $status instanceof \BackedEnum ? view('components.badge', ['status' => $status])->render() : e((string) $status);
            });
        // dd('test');

        return $this->configure($table)->rawColumns(array_merge(['select_checkbox', 'status_badge', 'approval_status_badge'], $this->rawColumns()))->toJson();
    }

    protected function rawColumns(): array
    {
        return [];
    }

    protected function configure(EloquentDataTable $table): EloquentDataTable
    {
        return $table;
    }
}
