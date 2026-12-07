<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

/** Serves the public password reset forms and delegates token checks to Laravel's password broker. */
class PasswordResetController extends Controller
{
    /**
     * Render the public form for requesting a password reset link.
     *
     * @return View
     */
    public function requestForm(): View
    {
        return view('public.forgot-password');
    }

    /**
     * Validate the email and ask the password broker to send a reset link. Redirect back with the broker
     * outcome.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @return RedirectResponse
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     */
    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $status = Password::sendResetLink($request->only('email'));

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', __($status))
            : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }

    /**
     * Show the password reset form with the token from the URL and email from the request.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @param string $token Password reset token carried in the route.
     * @return View
     */
    public function resetForm(Request $request, string $token): View
    {
        return view('public.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    /**
     * Validate email, token and a confirmed password of at least eight characters. The broker callback
     * hashes the password, rotates remember_token, emits PasswordReset and audits the reset.
     *
     * @param Request $request Current HTTP request containing filters, actor or session data as required by this action.
     * @param AuditLogger $auditLogger Writer for attributable audit entries.
     * @return RedirectResponse
     * @throws \Illuminate\Validation\ValidationException If request input or the delegated workflow fails validation.
     */
    public function resetPassword(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            /** Persist the new password and remember token, then emit and audit the reset. */ function (User $user, string $password) use ($auditLogger): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->saveQuietly();

                event(new PasswordReset($user));

                $auditLogger->log(
                    action: 'password_reset',
                    tableName: 'users',
                    recordId: $user->id,
                    oldValues: null,
                    newValues: ['email' => $user->email],
                    userId: $user->id,
                );
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }
}
