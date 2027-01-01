<?php

namespace App\Enums\Concerns;

/**
 * Shared helpers for string-backed enums that mirror database ENUM columns.
 */
trait HasLabels
{
    /** Human-readable label in the reader's language, e.g. "on_the_way" => "On The Way". */
    public function label(): string
    {
        return __($this->englishLabel());
    }

    /** The label for text that is saved, which is always English. */
    public function englishLabel(): string
    {
        return ucwords(str_replace('_', ' ', $this->value));
    }

    /** @return list<string> All raw values, e.g. for Rule::in(...) validation. */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** @return array<string, string> value => label, e.g. for <select> options. */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
