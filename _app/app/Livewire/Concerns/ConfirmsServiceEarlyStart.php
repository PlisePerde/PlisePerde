<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Services\Legal\ServiceEarlyStartConsent;

/**
 * The buyer's optional, express request that a service in the basket starts before the withdrawal period ends (LEG-03-0095):
 * asked only when the basket holds a service. The component uses HandlesCheckoutServiceArea.
 */
trait ConfirmsServiceEarlyStart
{
    public bool $requestServiceEarlyStart = false;

    public function serviceEarlyStartLabel(): ?string
    {
        return $this->serviceProductIds() === [] ? null : app(ServiceEarlyStartConsent::class)->text(app()->getLocale());
    }

    private function serviceEarlyStartRequested(): bool
    {
        return $this->requestServiceEarlyStart && $this->serviceEarlyStartLabel() !== null;
    }
}
