<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: ->middleware('role:admin') or ->middleware('role:merchant,admin').
 *
 * Also logs out users whose account was blocked/deactivated after they signed in,
 * so a status change by an admin takes effect on the user's next request.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('login'));
        }

        if (! $user->isActive()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['login' => __('Your account is :status. Please contact support.', ['status' => __($user->status->value)])]);
        }

        if ($roles !== [] && ! $user->hasRole(...$roles)) {
            abort(403, __('You do not have access to this area.'));
        }

        return $next($request);
    }
}
