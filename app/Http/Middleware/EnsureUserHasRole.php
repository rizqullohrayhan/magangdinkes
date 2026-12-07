<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Protects the hr.*, sv.*, in.* and ex.* route groups using users.role and users.is_active before controllers run. */
class EnsureUserHasRole
{
    /**
     * Enforce the route's allowed roles before delegating to the next middleware.
     *
     * Redirect guests to login. For inactive accounts, log out the web guard,
     * invalidate the session, regenerate its CSRF token and redirect with an error.
     *
     * @param Request $request Current web request with user and session state.
     * @param Closure $next Continuation for an active user with an allowed role.
     * @param string ...$roles Accepted users.role backing values for this route.
     * @return Response Redirect or downstream response.
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException If an active user's role is outside the route allowlist.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        if (! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => __('auth.inactive'),
            ]);
        }

        if (! in_array($user->role->value, $roles, true)) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}
