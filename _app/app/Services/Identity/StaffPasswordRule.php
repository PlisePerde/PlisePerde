<?php

declare(strict_types=1);

namespace App\Services\Identity;

use Illuminate\Validation\Rules\Password;

/**
 * The one rule for a password of a staff account, whether an administrator types it or its owner changes it (DK-03).
 */
final class StaffPasswordRule
{
    public static function rule(): Password
    {
        // The shop's one rule (letters and a digit, MUS-64) with the longer minimum of a staff account.
        return Password::defaults()->rules('min:'.config()->integer('panel_limits.password.min_length'));
    }

    public static function hint(): string
    {
        return (string) __('order_ops.staff_password.hint', ['count' => config()->integer('panel_limits.password.min_length')]);
    }
}
