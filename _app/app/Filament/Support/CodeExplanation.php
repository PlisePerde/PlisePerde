<?php

declare(strict_types=1);

namespace App\Filament\Support;

/**
 * A provider or gate reason code in words; an unknown code is shown as it came.
 */
final class CodeExplanation
{
    public static function of(string $group, ?string $code): ?string
    {
        if ($code === null || $code === '') {
            return null;
        }

        // "template_invalid:detail" is explained by its first part.
        $key = $group.'.'.explode(':', $code, 2)[0];

        return trans()->has($key) ? __($key).' ('.$code.')' : $code;
    }
}
