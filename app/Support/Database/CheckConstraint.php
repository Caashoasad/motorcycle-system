<?php

namespace App\Support\Database;

use Illuminate\Support\Facades\DB;

/**
 * Adds SQL CHECK constraints, which Laravel's schema builder does not support.
 *
 * MySQL 8.0.16+ and MariaDB 10.2+ enforce CHECK constraints. On other drivers
 * (e.g. the SQLite database used by the test suite) the call is a no-op, so the
 * same migrations work everywhere while production keeps database-level rules.
 */
class CheckConstraint
{
    /**
     * @param  array<string, string>  $checks  constraint name => SQL expression
     */
    public static function add(string $table, array $checks): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        foreach ($checks as $name => $expression) {
            DB::statement("ALTER TABLE `{$table}` ADD CONSTRAINT `{$name}` CHECK ({$expression})");
        }
    }
}
