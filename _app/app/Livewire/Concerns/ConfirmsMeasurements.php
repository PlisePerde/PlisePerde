<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Models\Order;
use App\Services\Audit\AuditLogger;
use App\Settings\CartSettings;

/**
 * The tick "I have checked my measurements" before an order with made-to-measure goods (S-06). Asked only while the shop
 * switches it on; a confirmed order is noted in the audit log with the sentence the customer saw.
 */
trait ConfirmsMeasurements
{
    public bool $measurementsConfirmed = false;

    public function asksMeasureConfirmation(): bool
    {
        return app(CartSettings::class)->measure_confirmation_enabled
            && $this->cartItems->contains(fn ($item): bool => (bool) $this->lineProducts->get($item->product_id)?->type->isWithdrawalExempt());
    }

    public function measureConfirmationText(): string
    {
        $own = trim(app(CartSettings::class)->measure_confirmation_text[app()->getLocale()] ?? '');

        return $own === '' ? (string) __('store.checkout.measure_confirmation') : $own;
    }

    /**
     * Says so under the box and refuses the order while the tick is missing.
     */
    private function measurementConfirmationMissing(): bool
    {
        if (! $this->asksMeasureConfirmation() || $this->measurementsConfirmed) {
            return false;
        }

        $this->addError('measurementsConfirmed', (string) __('store.checkout.measure_confirmation_required'));

        return true;
    }

    private function noteMeasurementConfirmation(Order $order, bool $asked, string $text): void
    {
        if ($asked) {
            app(AuditLogger::class)->record('orders', 'measurements_confirmed', 'Measurements confirmed by the customer', ['order' => $order->public_id, 'text' => $text, 'locale' => app()->getLocale()], $order);
        }
    }
}
