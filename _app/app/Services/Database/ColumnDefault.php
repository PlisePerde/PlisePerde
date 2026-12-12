<?php

declare(strict_types=1);

namespace App\Services\Database;

use Illuminate\Support\Facades\DB;

/**
 * Turns the COLUMN_DEFAULT of `information_schema` back into a DEFAULT clause. MySQL stores the bare value and NULL for "no
 * default"; MariaDB 10.6 stores a ready SQL literal (`'abc'`, `0`, `current_timestamp()`) and the text `NULL` for "no default",
 * so quoting it again would write `DEFAULT 'NULL'` or a doubly quoted string (ADR-0795).
 */
final class ColumnDefault
{
    public static function clause(?string $stored): string
    {
        if ($stored === null) {
            return '';
        }

        if (DB::getDriverName() === 'mariadb') {
            return $stored === 'NULL' ? '' : ' DEFAULT '.$stored;
        }

        return ' DEFAULT '.DB::connection()->getPdo()->quote($stored);
    }
}
