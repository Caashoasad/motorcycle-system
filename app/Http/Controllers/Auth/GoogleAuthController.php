<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AdminActivityLogger;
use App\Support\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request, AdminActivityLogger $logger): RedirectResponse
    {
        if ($request->filled('error')) {
            return redirect()->route('login')->withErrors([
                'google' => __('Google sign-in was cancelled. Please try again.'),
            ]);
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException) {
            return redirect()->route('login')->withErrors([
                'google' => __('Google sign-in expired. Please try again.'),
            ]);
        }

        $googleId = (string) $googleUser->getId();
        $email = Str::lower(trim((string) $googleUser->getEmail()));

        if (
            $googleId === ''
            || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || ($googleUser->user['verified_email'] ?? false) !== true
        ) {
            return redirect()->route('login')->withErrors([
                'google' => __('Google did not provide a verified email address. Please use another sign-in method.'),
            ]);
        }

        $user = User::query()->where('google_id', $googleId)->first()
            ?? User::query()->where('email', $email)->first();

        if ($user?->google_id && $user->google_id !== $googleId) {
            return redirect()->route('login')->withErrors([
                'google' => __('This email is connected to a different Google account. Please sign in another way.'),
            ]);
        }

        if ($user && ! $user->isActive()) {
            return redirect()->route('login')->withErrors([
                'google' => __('Your account is not active. Please contact support.'),
            ]);
        }

        if (! $user) {
            $name = trim((string) $googleUser->getName());

            $user = new User([
                'full_name' => Str::limit($name !== '' ? $name : Str::before($email, '@'), 150, ''),
                'email' => $email,
                'phone' => null,
                'password' => Str::random(64),
                'role' => UserRole::Customer,
                'status' => UserStatus::Active,
            ]);
            $user->forceFill(['google_id' => $googleId])->save();
        } elseif (! $user->google_id) {
            $user->forceFill(['google_id' => $googleId])->save();
        }

        Auth::login($user);
        $request->session()->regenerate();

        $logger->log($user, 'auth.login', 'Signed in with Google');

        return redirect()->intended(route('dashboard'))
            ->with('status', __('Welcome back, :name!', ['name' => $user->full_name], Locale::resolve($request, $user)));
    }
}
