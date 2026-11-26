<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(): View
    {
        $logs = AuditLog::query()
            ->with('user')
            ->latest('id')
            ->paginate(20);

        return view('hr.audit-logs', [
            'logs' => $logs,
        ]);
    }
}
