<?php

declare(strict_types=1);

namespace App\Services\Customers;

/**
 * One typed full name read as given and family name (CK-003): whitespace is collapsed, the last word is the family name and
 * everything before it the given name. A single word is a given name only.
 */
final class FullName
{
    /**
     * @return array{name: string, first_name: string, last_name: ?string}
     */
    public static function split(string $typed): array
    {
        $words = preg_split('/\s+/u', trim($typed), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $last = count($words) > 1 ? array_pop($words) : null;

        return ['name' => implode(' ', [...$words, ...($last === null ? [] : [$last])]), 'first_name' => implode(' ', $words), 'last_name' => $last];
    }
}
