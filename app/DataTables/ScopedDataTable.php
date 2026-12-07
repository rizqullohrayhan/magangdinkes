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

/**
 * Provides common Yajra DataTables JSON rendering, escaped enum badges and selection cells for
 * role-scoped tables.
 */
abstract class ScopedDataTable
{
    /**
     * Define the Eloquent source and request-specific visibility constraints for a table.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @return Builder
     */
    abstract public function query(Request $request): Builder;

    /**
     * Build DataTables JSON from the scoped query. Gate selection checkboxes by row state, render status
     * and approval badges, then allow only the declared render columns to contain HTML.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @return \Illuminate\Http\JsonResponse
     */
    public function response(Request $request)
    {
        $table = DataTables::eloquent($this->query($request))
            ->addColumn('select_checkbox', /** Enable bulk selection only for actionable row states and escape checkbox labels. */ function (Model $model): string {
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
            ->addColumn('status_badge', /** Render the backed status enum or escape its plain-text fallback. */ function (Model $model): string {
                $status = $model->getAttribute('status');

                return $status instanceof \BackedEnum ? view('components.badge', ['status' => $status])->render() : e((string) $status);
            })
            ->addColumn('approval_status_badge', /** Render the approval enum or escape its plain-text fallback. */ function (Model $model): string {
                $status = $model->getAttribute('approval_status');

                return $status instanceof \BackedEnum ? view('components.badge', ['status' => $status])->render() : e((string) $status);
            });

        return $this->configure($table)->rawColumns(array_merge(['select_checkbox', 'status_badge', 'approval_status_badge'], $this->rawColumns()))->toJson();
    }

    /**
     * Declare an empty list of additional trusted HTML columns by default.
     *
     * @return list<string>
     */
    protected function rawColumns(): array
    {
        return [];
    }

    /**
     * Return the base table unchanged so subclasses can supply additional presentation rules.
     *
     * @param EloquentDataTable $table Scoped DataTables adapter that builds the response rows.
     * @return EloquentDataTable
     */
    protected function configure(EloquentDataTable $table): EloquentDataTable
    {
        return $table;
    }
}
