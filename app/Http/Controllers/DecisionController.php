<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** Handler demo untuk modal setujui/tolak. Pecah per modul (aplikasi, presensi, log, sertifikat) saat integrasi. */
class DecisionController extends Controller
{
    public function __invoke(Request $r)
    {
        $r->validate([
            'decision' => 'required|in:approve,reject', 
            'subject' => 'required', 
            'reason' => 'required_if:decision,reject', 
            'placement' => 'nullable|string'
        ]);
        $msg = $r->decision === 'approve' ? 'Disetujui' : 'Ditolak';
        $extra = $r->placement ? " — penempatan: {$r->placement}" : '';
        return back()->with('status', "{$msg}: {$r->subject}{$extra}");
    }
}
