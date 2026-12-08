<?php

declare(strict_types=1);

namespace App\Services\Legal;

use App\Settings\LegalSettings;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The longest time to deliver (`legal.max_performance_days`, from the day the order reaches the shop) and the separate consent an
 * order needs when its expected delivery day lies beyond it (delivery policy §1, distance sales contract 6.2). One rule for the
 * payment page, the order and the contract text.
 */
final readonly class LateDelivery
{
    public function __construct(private LegalSettings $legal) {}

    public function limitDays(): int
    {
        return $this->legal->max_performance_days;
    }

    public function exceeds(CarbonInterface $expected, CarbonInterface $orderedAt): bool
    {
        return $expected->toDateString() > $orderedAt->copy()->addDays($this->limitDays())->toDateString();
    }

    /**
     * The words the buyer ticks, kept on the order as the proof of what was agreed.
     */
    public function consentText(CarbonInterface $expected, string $locale): string
    {
        return (string) __('consumer_rights.late_delivery.consent', ['days' => $this->limitDays(), 'date' => CarbonImmutable::instance($expected)->settings(['locale' => $locale])->isoFormat('LL')], $locale);
    }
}
