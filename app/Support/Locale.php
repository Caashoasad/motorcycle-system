<?php

namespace App\Support;

use Illuminate\Http\Request;

/** The site's languages, and which one a visitor gets. */
class Locale
{
    public const COOKIE = 'site_locale';

    /** @var array<string, string> code => name in that language */
    public const AVAILABLE = ['so' => 'Soomaali', 'en' => 'English'];

    /** The language the visitor picked, or the default. */
    public static function resolve(Request $request): string
    {
        $chosen = $request->cookie(self::COOKIE);

        return is_string($chosen) && isset(self::AVAILABLE[$chosen])
            ? $chosen
            : config('mdms.default_locale');
    }
}
