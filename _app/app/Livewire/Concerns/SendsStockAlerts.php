<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Data\Pricing\ValidConfiguration;
use App\Services\Automations\BackInStockService;
use App\Services\Security\RateLimits;
use App\Services\Security\RetryAfter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

/**
 * The back-in-stock request of the wizard and of the simple add-to-cart (OTM-18): the address is checked, the request is rate
 * limited and the subscription records the exact configuration. The component declares `productId`, `notifyEmail`, `notifySent`
 * and says which configuration may be asked about.
 */
trait SendsStockAlerts
{
    public function notifyWhenBack(): void
    {
        $this->notifySent = false;
        $this->validate(['notifyEmail' => ['required', 'email:rfc', 'max:254']]);
        $configuration = $this->stockAlertConfiguration();

        if (! $configuration instanceof ValidConfiguration) {
            return;
        }

        $limit = app(RateLimits::class)->values('stock_alert');
        $key = 'stock-alert:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, $limit['max'])) {
            $this->addError('notifyEmail', RetryAfter::append((string) __('store.stock_alert.throttled'), $key));

            return;
        }

        RateLimiter::hit($key, $limit['decay_seconds']);
        $userId = Auth::id();
        app(BackInStockService::class)->subscribe($this->productId, [
            'width_mm' => $configuration->widthMm, 'height_mm' => $configuration->heightMm, 'option_ids' => $configuration->optionIds(),
            'quantity' => $configuration->quantity, 'variant_id' => $configuration->variant->id,
        ], $this->notifyEmail, app()->getLocale(), is_int($userId) ? $userId : null);
        $this->notifySent = true;
    }

    /** The configuration the visitor may be told about: valid, not sellable now and the notice offered; null otherwise. */
    abstract protected function stockAlertConfiguration(): ?ValidConfiguration;
}
