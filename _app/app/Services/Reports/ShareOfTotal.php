<?php

declare(strict_types=1);

namespace App\Services\Reports;

/**
 * A share as the panel writes it, one decimal, from whole numbers only.
 */
final class ShareOfTotal
{
    public static function percent(int $part, int $total): string
    {
        if ($total <= 0) {
            return '—';
        }

        $permille = intdiv($part * 2000 + $total, 2 * $total);

        return '%'.intdiv($permille, 10).','.($permille % 10);
    }
}
