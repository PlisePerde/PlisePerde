<?php

declare(strict_types=1);

namespace App\Services\Store\Shopping;

use App\Services\Localization\ShopClock;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Where a campaign stands on the shop's own calendar and the sentence that says so: valid between two dates, from one, until
 * one, not started or ended. Dates are written by the one shop clock, so the reader sees them in the shop's time zone.
 */
final readonly class PromoWindow
{
    public const string ALWAYS = 'always';

    public const string UPCOMING = 'upcoming';

    public const string RUNNING = 'running';

    public const string ENDED = 'ended';

    public function __construct(private ShopClock $clock) {}

    /**
     * @return array{state: string, text: string|null}
     */
    public function describe(CarbonInterface|string|null $from, CarbonInterface|string|null $until): array
    {
        $start = $from === null ? null : CarbonImmutable::parse($from);
        $end = $until === null ? null : CarbonImmutable::parse($until);
        $now = $this->clock->now();

        if (! $start instanceof CarbonImmutable && ! $end instanceof CarbonImmutable) {
            return ['state' => self::ALWAYS, 'text' => null];
        }

        if ($end instanceof CarbonImmutable && $end->lessThan($now)) {
            return ['state' => self::ENDED, 'text' => __('shopping.promo_terms.ended')];
        }

        $state = $start instanceof CarbonImmutable && $start->greaterThan($now) ? self::UPCOMING : self::RUNNING;

        return ['state' => $state, 'text' => $this->sentence($start, $end)];
    }

    private function sentence(?CarbonImmutable $start, ?CarbonImmutable $end): string
    {
        return match (true) {
            $start instanceof CarbonImmutable && $end instanceof CarbonImmutable => __('shopping.promo_terms.valid_between', ['from' => $this->clock->longDate($start), 'to' => $this->clock->longDate($end)]),
            $start instanceof CarbonImmutable => __('shopping.promo_terms.valid_from', ['date' => $this->clock->longDate($start)]),
            default => __('shopping.promo_terms.valid_until', ['date' => $this->clock->longDate((string) $end)]),
        };
    }
}
