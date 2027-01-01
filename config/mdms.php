<?php

/*
|--------------------------------------------------------------------------
| Motorcycle Delivery Management System (MDMS) settings
|--------------------------------------------------------------------------
| Every value comes from .env with a safe local-development default, so the
| app runs on a fresh XAMPP install before any external keys exist.
*/

return [

    // Language for visitors who haven't chosen one: "so" (Somali) or "en" (English).
    'default_locale' => env('MDMS_DEFAULT_LOCALE', 'so'),

    'brand' => [
        'name' => env('MDMS_BRAND_NAME', 'OOGGO'),
        'tagline' => 'Fast motorcycle delivery across Bosaso',
        // Design system palette (also defined as CSS variables in public/css/mdms.css).
        'colors' => [
            'navy' => '#14213D',
            'orange' => '#FCA311',
            'canvas' => '#F8FAFC',
            'card' => '#FFFFFF',
            'text' => '#0F172A',
        ],
    ],

    'currency' => [
        'code' => env('MDMS_CURRENCY', 'USD'),
        'symbol' => env('MDMS_CURRENCY_SYMBOL', '$'),
    ],

    'orders' => [
        // Minutes after ordering in which a customer can cancel, if nobody has started on the order.
        'cancel_minutes' => (int) env('MDMS_CANCEL_MINUTES', 5),
    ],

    // Launch market. Used to centre maps and as the coordinate fallback.
    'market' => [
        'city' => env('MDMS_CITY', 'Bosaso'),
        'region' => env('MDMS_REGION', 'Puntland'),
        'country' => env('MDMS_COUNTRY', 'Somalia'),
        'latitude' => (float) env('MDMS_DEFAULT_LAT', 11.2842),
        'longitude' => (float) env('MDMS_DEFAULT_LNG', 49.1816),
        'max_delivery_km' => (float) env('MDMS_MAX_DELIVERY_KM', 25),
        'timezone' => env('MDMS_DISPLAY_TIMEZONE', 'Africa/Mogadishu'),
    ],

    'maps' => [
        // Leave empty for local dev: pages fall back to coordinates + an OpenStreetMap link.
        'google_api_key' => env('GOOGLE_MAPS_API_KEY'),
    ],

    'sms' => [
        // "log" writes SMS to storage/logs/laravel.log; real providers are added in Phase 10.
        'driver' => env('SMS_DRIVER', 'log'),
        'sender_id' => env('SMS_SENDER_ID', 'OOGGO'),
    ],

    'payments' => [
        'mock_enabled' => (bool) env('MDMS_MOCK_PAYMENTS', false),
        // Mobile-money gateways stay disabled until official merchant credentials exist (Phase 9).
        'evc_plus' => ['enabled' => (bool) env('EVC_PLUS_ENABLED', false), 'merchant_id' => env('EVC_PLUS_MERCHANT_ID'), 'api_key' => env('EVC_PLUS_API_KEY')],
        'edahab' => ['enabled' => (bool) env('EDAHAB_ENABLED', false), 'api_key' => env('EDAHAB_API_KEY'), 'secret' => env('EDAHAB_SECRET')],
        'golis' => ['enabled' => (bool) env('GOLIS_ENABLED', false), 'api_key' => env('GOLIS_API_KEY')],
    ],

    // First administrator, created by `php artisan db:seed`.
    'admin' => [
        'name' => env('MDMS_ADMIN_NAME', 'System Administrator'),
        'email' => env('MDMS_ADMIN_EMAIL', 'admin@mdms.local'),
        'phone' => env('MDMS_ADMIN_PHONE', '+252900000000'),
        'password' => env('MDMS_ADMIN_PASSWORD', 'ChangeMe@2026'),
    ],

];
