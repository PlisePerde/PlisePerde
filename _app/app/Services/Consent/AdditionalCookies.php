<?php

declare(strict_types=1);

namespace App\Services\Consent;

use App\Settings\LegalSettings;

/**
 * The cookie rows the shop adds for outside services it connected (P-08): one per line, "name | provider | purpose |
 * duration", written in each language. A line without all four parts is not shown.
 */
final readonly class AdditionalCookies
{
    private const int PARTS = 4;

    public function __construct(private LegalSettings $legal) {}

    /**
     * @return list<array{name: string, provider: string, purpose: string, duration: string}>
     */
    public function for(string $locale): array
    {
        $rows = [];

        foreach (preg_split('/\R/u', (string) ($this->legal->additional_cookies[$locale] ?? '')) ?: [] as $line) {
            $parts = array_map(trim(...), explode('|', $line));

            if (count($parts) === self::PARTS && ! in_array('', $parts, true)) {
                $rows[] = ['name' => $parts[0], 'provider' => $parts[1], 'purpose' => $parts[2], 'duration' => $parts[3]];
            }
        }

        return $rows;
    }
}
