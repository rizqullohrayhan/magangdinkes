<?php

namespace App\Http\Controllers\Hr;

use App\DataTables\AuditLogDataTable;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Provides the SDMK audit log page, table and CSV export through AuditLogDataTable. */
class AuditLogController extends Controller
{
    /**
     * Render the SDMK audit log page with users for the filter selector.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @return View
     */
    public function index(Request $request): View
    {
        return view('hr.audit-logs', [
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Return filtered audit log rows as DataTables JSON.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @param AuditLogDataTable $table Scoped DataTables adapter that builds the response rows.
     * @return \Illuminate\Http\JsonResponse
     */
    public function data(Request $request, AuditLogDataTable $table)
    {
        return $table->response($request);
    }

    /**
     * Export all matching audit logs as CSV, including actor, action, table, record ID and IP address.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @param AuditLogDataTable $table Scoped DataTables adapter that builds the response rows.
     * @return \Illuminate\Http\Response
     */
    public function export(Request $request, AuditLogDataTable $table)
    {
        $logs = $table->query($request)->with('user:id,name')->latest('id')->get();
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, ['Waktu', 'Pengguna', 'Aksi', 'Tabel', 'ID Rekaman', 'Alamat IP']);
        foreach ($logs as $log) {
            fputcsv($stream, [$log->created_at?->timezone(config('app.timezone'))->format('Y-m-d H:i:s'), $log->user?->name ?? 'Sistem', $log->action, $log->table_name, $log->record_id, $log->ip_address]);
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return response($csv, 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="audit-log.csv"']);
    }
}
