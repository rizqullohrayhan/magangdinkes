<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->dashboardRoute());
        }

        return view('public.login');
    }

    public function store(LoginRequest $request, AuditLogger $auditLogger): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        $user = $request->user();
        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        $auditLogger->log(
            action: 'login',
            tableName: 'users',
            recordId: $user->id,
            oldValues: null,
            newValues: [
                'email' => $user->email,
                'role' => $user->role->value,
            ],
            userId: $user->id,
        );

        return redirect()->route($user->dashboardRoute());
    }

    public function destroy(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $user = $request->user();

        if ($user !== null) {
            $auditLogger->log(
                action: 'logout',
                tableName: 'users',
                recordId: $user->id,
                oldValues: null,
                newValues: ['email' => $user->email],
                userId: $user->id,
            );
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda berhasil keluar dari sistem.');
    }
}
