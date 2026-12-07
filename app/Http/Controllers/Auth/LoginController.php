<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Handles public login and authenticated logout with LoginRequest and AuditLogger. */
class LoginController extends Controller
{
    /**
     * Redirect signed-in users to their role dashboard, or render the public login form.
     *
     * @return View|RedirectResponse
     */
    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route(Auth::user()->dashboardRoute());
        }

        return view('public.login');
    }

    /**
     * Authenticate the active account, rotate the session, quietly update last_login_at and audit login
     * before redirecting to the role dashboard.
     *
     * @param LoginRequest $request Validated login form request.
     * @param AuditLogger $auditLogger Writer for attributable audit entries.
     * @return RedirectResponse
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     */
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

    /**
     * Audit an authenticated logout, clear the web guard, invalidate the session and regenerate the CSRF
     * token before redirecting to login.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @param AuditLogger $auditLogger Writer for attributable audit entries.
     * @return RedirectResponse
     */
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
