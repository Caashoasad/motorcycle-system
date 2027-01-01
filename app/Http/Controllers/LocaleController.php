<?php

namespace App\Http\Controllers;

use App\Support\Locale;
use Illuminate\Http\RedirectResponse;

/** Remembers the visitor's language for a year and returns to the page they were on. */
class LocaleController extends Controller
{
    public function __invoke(string $locale): RedirectResponse
    {
        abort_unless(isset(Locale::AVAILABLE[$locale]), 404);

        return back(fallback: route('home'))->withCookie(cookie(Locale::COOKIE, $locale, 60 * 24 * 365));
    }
}
