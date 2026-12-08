<?php

declare(strict_types=1);

namespace App\Enums\Concerns;

/**
 * The stored values of a backed enum, for `in:` validation and select options (one definition for every enum that needs it).
 */
trait ListsValues
{
    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => (string) $case->value, self::cases());
    }
}
