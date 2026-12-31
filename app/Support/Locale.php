<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\Request;

/** The site's languages, and which one a visitor gets. */
class Locale
{
    public const COOKIE = 'site_locale';

    /** @var array<string, string> code => name in that language */
    public const AVAILABLE = ['so' => 'Soomaali', 'en' => 'English'];

    /**
     * Visitors and customers get the language they picked, or the default.
     * The admin, merchant and driver areas are written in English only, so their
     * shared pages (profile, notifications, support) stay in English too.
     */
    public static function resolve(Request $request, ?User $user): string
    {
        if ($user && $user->role !== UserRole::Customer && ! $request->routeIs('home')) {
            return 'en';
        }

        $chosen = $request->cookie(self::COOKIE);

        return is_string($chosen) && isset(self::AVAILABLE[$chosen])
            ? $chosen
            : config('mdms.default_locale');
    }
}
