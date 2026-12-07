<?php

namespace App\DataTables;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Yajra\DataTables\EloquentDataTable;

/** Supplies filtered audit log rows for the SDMK table and export. */
class AuditLogDataTable extends ScopedDataTable
{
    /**
     * Build the audit-log query with optional user and creation date filters and the user name relation.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @return Builder
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     */
    public function query(Request $request): Builder
    {
        $filters = $request->validate(['user_id' => ['nullable', 'integer', 'exists:users,id'], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);

        return AuditLog::query()->select(['id', 'user_id', 'action', 'table_name', 'record_id', 'ip_address', 'created_at'])
            ->with('user:id,name')->when($filters['user_id'] ?? null, /** Apply the filter for user id. */ fn ($q, $id) => $q->where('user_id', $id))
            ->when($filters['from'] ?? null, /** Apply the filter for created at. */ fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, /** Apply the filter for created at. */ fn ($q, $date) => $q->whereDate('created_at', '<=', $date));
    }

    /**
     * Display the user name or system fallback and format the timestamp in the application timezone.
     *
     * @param EloquentDataTable $table Scoped DataTables adapter that builds the response rows.
     * @return EloquentDataTable
     */
    protected function configure(EloquentDataTable $table): EloquentDataTable
    {
        return $table->addColumn('user_name', /** Resolve user name for the table row. */ fn (AuditLog $log) => $log->user?->name ?? 'Sistem')
            ->editColumn('created_at', /** Format created at for the table. */ fn (AuditLog $log) => $log->created_at?->timezone(config('app.timezone'))->translatedFormat('d M Y H:i'));
    }
}
