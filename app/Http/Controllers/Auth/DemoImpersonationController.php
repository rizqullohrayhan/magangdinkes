<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DemoImpersonationController extends Controller
{
    public function __invoke(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        if (! app()->environment('local') || ! config('app.demo_roles')) {
            abort(404);
        }

        $validated = $request->validate([
            'role' => ['required', 'string', 'in:hr_admin,supervisor,intern,executive'],
        ]);

        $role = UserRole::from($validated['role']);
        $preferredEmail = config('demo.accounts.' . $role->value);

        $targetUser = User::query()
            ->active()
            ->ofRole($role)
            ->when($preferredEmail, fn ($q) => $q->orderByRaw('CASE WHEN email = ? THEN 0 ELSE 1 END', [$preferredEmail]))
            ->orderBy('id')
            ->first();

        if ($targetUser === null) {
            return back()->withErrors(['role' => 'Akun demo untuk peran tersebut tidak ditemukan.']);
        }

        Auth::login($targetUser);
        $request->session()->regenerate();
        $targetUser->forceFill(['last_login_at' => now()])->saveQuietly();

        $auditLogger->log(
            action: 'impersonate',
            tableName: 'users',
            recordId: $targetUser->id,
            oldValues: null,
            newValues: [
                'email' => $targetUser->email,
                'role' => $targetUser->role->value,
            ],
            userId: $targetUser->id,
        );

        return redirect()->route($targetUser->dashboardRoute())
            ->with('status', "Masuk sebagai {$targetUser->name} ({$targetUser->role->label()}).");
    }
}
