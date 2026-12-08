<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Illuminate\Support\Facades\Auth;

/**
 * A person's name in a list: in full for staff who may see personal data, reduced to the first letter of each word for everyone else (ROL-06, KVKK).
 */
final class MaskedName
{
    private const string MASK = '***';

    public static function of(?string $name): ?string
    {
        if ($name === null || $name === '') {
            return $name;
        }

        if (Auth::user()?->can('view_personal_data')) {
            return $name;
        }

        $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return implode(' ', array_map(static fn (string $word): string => mb_substr($word, 0, 1).self::MASK, $words));
    }
}
