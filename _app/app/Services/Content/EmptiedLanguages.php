<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Services\Localization\Locales;

/**
 * The active languages whose tab was sent without a title: their stored text must go (PM-13, ADR-0120).
 */
final readonly class EmptiedLanguages
{
    public function __construct(private Locales $locales) {}

    /**
     * @param  array<int|string, mixed>  $translations  locale => submitted fields
     * @return list<string>
     */
    public function among(array $translations): array
    {
        $active = $this->locales->codes();
        $emptied = [];

        foreach ($translations as $locale => $row) {
            if (in_array($locale, $active, true) && is_array($row) && array_key_exists('title', $row) && trim(strip_tags((string) $row['title'])) === '') {
                $emptied[] = $locale;
            }
        }

        return $emptied;
    }
}
