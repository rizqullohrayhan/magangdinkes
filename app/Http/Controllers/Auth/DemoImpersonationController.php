<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\Auth\DemoImpersonationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Handles the local demo role shortcut after DemoImpersonationRequest permits it. */
class DemoImpersonationController extends Controller
{
    /**
     * Resolve the configured active demo account, persist the audit and login timestamp, sign into the web
     * guard and regenerate the session. Return a role error if the account is unavailable.
     *
     * @param DemoImpersonationRequest $request Validated demo impersonation form request.
     * @param AuditLogger $auditLogger Writer for attributable audit entries.
     * @return RedirectResponse
     */
    public function __invoke(DemoImpersonationRequest $request, AuditLogger $auditLogger): RedirectResponse
    {
        $role = UserRole::from($request->validated('role'));
        $preferredEmail = config('app.demo_accounts.' . $role->value);

        $targetUser = User::query()
            ->active()
            ->ofRole($role)
            ->where('email', $preferredEmail)
            ->orderBy('id')
            ->first();

        if ($targetUser === null) {
            return back()->withErrors(['role' => 'Akun demo untuk peran tersebut tidak ditemukan.']);
        }

        DB::transaction(/** Persist the demo login timestamp and impersonation audit together. */ function () use ($targetUser, $auditLogger): void {
            $targetUser->forceFill(['last_login_at' => now()])->saveQuietly();
            $auditLogger->log(
                action: 'impersonate',
                tableName: 'users',
                recordId: $targetUser->id,
                oldValues: null,
                newValues: ['email' => $targetUser->email, 'role' => $targetUser->role->value],
                userId: $targetUser->id,
            );
        });

        Auth::login($targetUser);
        $request->session()->regenerate();

        return redirect()->route($targetUser->dashboardRoute())
            ->with('status', "Masuk sebagai {$targetUser->name} ({$targetUser->role->label()}).");
    }
}
