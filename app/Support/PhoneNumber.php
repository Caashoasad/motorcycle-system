<?php

namespace App\Support;

/**
 * Normalises phone numbers so "+252 90 123 4567", "+252-901234567" and
 * "+252901234567" all match the same users.phone value.
 */
class PhoneNumber
{
    public static function normalize(?string $phone): string
    {
        return preg_replace('/[\s\-().]/', '', (string) $phone);
    }

    public static function looksLikePhone(string $value): bool
    {
        return (bool) preg_match('/^\+?[0-9\s\-().]{7,20}$/', trim($value));
    }
}
