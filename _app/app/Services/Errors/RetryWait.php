<?php

declare(strict_types=1);

namespace App\Services\Errors;

use Carbon\CarbonInterval;

/**
 * Writes a retry delay in the visitor's language in the largest fitting unit ("1 saat", "5 dakika", "30 saniye") instead of raw seconds.
 */
final readonly class RetryWait
{
    public function describe(int $seconds, ?string $locale = null): string
    {
        return CarbonInterval::seconds(max(1, $seconds))->cascade()->locale($locale ?? app()->getLocale())->forHumans(['parts' => 2, 'join' => true]);
    }
}
