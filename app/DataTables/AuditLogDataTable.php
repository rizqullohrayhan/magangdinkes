<?php

namespace App\DataTables;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Yajra\DataTables\EloquentDataTable;

class AuditLogDataTable extends ScopedDataTable
{
    public function query(Request $request): Builder
    {
        $filters = $request->validate(['user_id' => ['nullable', 'integer', 'exists:users,id'], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);

        return AuditLog::query()->select(['id', 'user_id', 'action', 'table_name', 'record_id', 'ip_address', 'created_at'])
            ->with('user:id,name')->when($filters['user_id'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date));
    }

    protected function configure(EloquentDataTable $table): EloquentDataTable
    {
        return $table->addColumn('user_name', fn (AuditLog $log) => $log->user?->name ?? 'Sistem')
            ->editColumn('created_at', fn (AuditLog $log) => $log->created_at?->timezone(config('app.timezone'))->translatedFormat('d M Y H:i'));
    }
}
