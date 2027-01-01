<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Str;

/** Sizes and colors of a product: reading what a merchant typed, and naming a choice. */
class ProductOptions
{
    public const MAX_VALUES = 15;

    public const MAX_LENGTH = 30;

    /** Common colors, saved by their English name so both languages can show them. */
    public const COLORS = [
        'Black' => '#1b1b1b', 'White' => '#ffffff', 'Gray' => '#8b9099', 'Red' => '#d32f2f',
        'Blue' => '#1e5fd0', 'Green' => '#2e8b46', 'Yellow' => '#f6c915', 'Orange' => '#f57c00',
        'Brown' => '#7a4a2b', 'Pink' => '#ee7fae', 'Purple' => '#7b3fa8', 'Gold' => '#c9a227',
    ];

    public const COMMON_SIZES = ['S', 'M', 'L', 'XL', 'XXL', '38', '39', '40', '41', '42', '43', '44'];

    /** @return list<string>|null the comma-separated values without blanks or repeats */
    public static function parse(?string $text): ?array
    {
        $values = collect(explode(',', (string) $text))
            ->map(fn (string $value) => Str::squish($value))
            ->filter(fn (string $value) => $value !== '')
            ->unique(fn (string $value) => Str::lower($value))
            ->values();

        return $values->isEmpty() ? null : $values->all();
    }

    /** @return list<string>|null like parse(), with known colors turned into their saved name */
    public static function parseColors(?string $text): ?array
    {
        $known = collect(self::COLORS)->keys()->flatMap(fn (string $color) => [
            Str::lower($color) => $color,
            Str::lower(__($color, [], 'so')) => $color,
        ]);

        $colors = collect(self::parse($text))->map(fn (string $color) => $known[Str::lower($color)] ?? $color)->unique()->values();

        return $colors->isEmpty() ? null : $colors->all();
    }

    /** Validation rule for the text a merchant types. */
    public static function rule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $values = self::parse(is_string($value) ? $value : null) ?? [];

            if (count($values) > self::MAX_VALUES || collect($values)->contains(fn (string $v) => mb_strlen($v) > self::MAX_LENGTH)) {
                $fail(__('Write up to :count choices, each at most :length letters, with commas between them.', [
                    'count' => self::MAX_VALUES, 'length' => self::MAX_LENGTH,
                ]));
            }
        };
    }

    /** "Size: M, Color: Black", or null when nothing was chosen. */
    public static function label(?string $size, ?string $color): ?string
    {
        return collect([
            $size !== null ? __('Size').': '.$size : null,
            $color !== null ? __('Color').': '.__($color) : null,
        ])->filter()->join(', ') ?: null;
    }
}
