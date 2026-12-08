<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * A reconciliation report whose new differences are also told to the staff who can fix them (STK-12).
 */
interface AlertsStaff
{
    /** The permission whose holders are told. */
    public function staffPermission(): string;

    /** Translation key of the notice; it receives `:count`. */
    public function staffMessageKey(): string;
}
