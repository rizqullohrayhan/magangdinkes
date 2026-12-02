<?php

namespace App\Http\Controllers\Hr;

use App\DataTables\AuditLogDataTable;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        return view('hr.audit-logs', [
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function data(Request $request, AuditLogDataTable $table)
    {
        return $table->response($request);
    }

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
