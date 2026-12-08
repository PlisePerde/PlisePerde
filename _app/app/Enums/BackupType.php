<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The three separately named and separately retained backup types (BCK-01, BCK-04).
 */
enum BackupType: string
{
    case Database = 'db';
    case Files = 'files';
    case Full = 'full';

    public function includesDatabase(): bool
    {
        return $this !== self::Files;
    }

    public function includesFiles(): bool
    {
        return $this !== self::Database;
    }
}
