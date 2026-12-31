<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AdminActivityLogger;
use App\Support\Locale;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, AdminActivityLogger $logger): RedirectResponse
    {
        $user = $request->authenticate();

        // Prevent session fixation.
        $request->session()->regenerate();

        $logger->log($user, 'auth.login', 'Signed in');

        return redirect()->intended(route('dashboard'))
            ->with('status', __('Welcome back, :name!', ['name' => $user->full_name], Locale::resolve($request, $user)));
    }

    public function destroy(Request $request, AdminActivityLogger $logger): RedirectResponse
    {
        if ($user = $request->user()) {
            $logger->log($user, 'auth.logout', 'Signed out');
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', __('You have been signed out.', locale: Locale::resolve($request, null)));
    }
}
