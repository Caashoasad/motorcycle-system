<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // The UI is Bootstrap 5, not Tailwind.
        Paginator::useBootstrapFive();

        // Build reset links from APP_URL, never from the request's Host header, which a visitor can forge.
        ResetPassword::createUrlUsing(fn (User $user, string $token) => rtrim(config('app.url'), '/')
            .route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()], false));
    }
}
