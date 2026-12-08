<?php

declare(strict_types=1);

namespace App\Services\Consent;

/**
 * The lifetime printed in the cookie register (KVG-06, TRK-20): the words come from the language file, the number from the
 * setting that really sets the cookie (`minutes_from`), the provider's documented value (`count`) or, for the consent cookie,
 * the configured consent lifetime. A language file never types a lifetime.
 */
final readonly class CookieDurationLabel
{
    private const array MINUTES_PER_UNIT = ['minutes' => 1, 'days' => 1440];

    public function __construct(private ConsentLifetime $consent) {}

    /**
     * @param  string|array{unit: string, count?: int, minutes_from?: string}  $duration
     */
    public function for(string|array $duration): string
    {
        if ($duration === 'consent_choice') {
            return $this->counted('days', $this->consent->days());
        }

        if (is_string($duration)) {
            return (string) __('store.cookies.durations.'.$duration);
        }

        $count = isset($duration['minutes_from'])
            ? intdiv(config()->integer($duration['minutes_from']), self::MINUTES_PER_UNIT[$duration['unit']])
            : $duration['count'] ?? 0;

        return $this->counted($duration['unit'], $count);
    }

    private function counted(string $unit, int $count): string
    {
        return trans_choice('store.cookies.durations.'.$unit, $count, ['count' => $count]);
    }
}
