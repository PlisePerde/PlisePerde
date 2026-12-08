<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Services\Legal\LateDelivery;
use App\Services\Production\RequestedDelivery;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Locked;

/**
 * The separate consent to a delivery beyond the longest time to deliver: asked only then, given for one day, and asked again
 * when the expected day moves. The component declares `requestedDate` and uses ShowsCheckoutOffer.
 */
trait ConfirmsLateDelivery
{
    public bool $acceptLateDelivery = false;

    /** The day the consent box was shown for; the tick counts for no other day. */
    #[Locked]
    public string $shownLateDeliveryDate = '';

    /**
     * The expected delivery day (Y-m-d) when it lies beyond the longest time to deliver, else null. It is the day the order would
     * store: the end of the estimate, or the later day the buyer asked for.
     */
    public function lateDeliveryDate(): ?CarbonImmutable
    {
        $range = $this->estimatedRange();

        if ($range === null) {
            return null;
        }

        $requested = app(RequestedDelivery::class)->accept($this->requestedDate === '' ? null : $this->requestedDate, $range['earliest']);
        $expected = $requested instanceof CarbonImmutable && $requested->greaterThan($range['latest']) ? $requested : $range['latest'];

        return app(LateDelivery::class)->exceeds($expected, now()) ? $expected : null;
    }

    /**
     * The longest delivery time in days when the expected day lies beyond it, so the buyer is warned before paying (MSF-27).
     */
    public function deliveryLimitExceeded(): ?int
    {
        return $this->lateDeliveryDate() === null ? null : app(LateDelivery::class)->limitDays();
    }

    public function lateDeliveryConsentLabel(): ?string
    {
        $date = $this->lateDeliveryDate();

        return $date === null ? null : app(LateDelivery::class)->consentText($date, app()->getLocale());
    }

    private function acceptedLateDeliveryDate(): ?string
    {
        return $this->acceptLateDelivery && $this->shownLateDeliveryDate !== '' ? $this->shownLateDeliveryDate : null;
    }

    private function lateDeliveryBlocksStage(): bool
    {
        $date = $this->lateDeliveryDate();

        return $date !== null && $this->acceptedLateDeliveryDate() !== $date->toDateString();
    }

    private function rememberLateDeliveryDate(): void
    {
        $current = $this->lateDeliveryDate()?->toDateString() ?? '';

        if ($current !== $this->shownLateDeliveryDate) {
            $this->shownLateDeliveryDate = $current;
            $this->acceptLateDelivery = false;
        }
    }
}
