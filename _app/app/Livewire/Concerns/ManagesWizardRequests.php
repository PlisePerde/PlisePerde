<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Actions\Cart\AddFabricSample;
use App\Data\Pricing\ValidConfiguration;
use App\Exceptions\Cart\SampleOrderException;
use App\Models\OptionGroup;
use App\Models\User;
use App\Services\Analytics\EcommerceEvents;
use App\Services\Cart\CurrentCart;
use App\Services\Cart\FabricSamples;
use App\Services\Inventory\StockAvailability;
use App\Services\Security\RateLimits;
use App\Services\Security\RetryAfter;
use App\Settings\AutomationSettings;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;

/**
 * What a visitor can ask for next to buying: a fabric sample and a back-in-stock notice, each rate limited.
 * The component declares `productId`, `choices`, `notifyEmail`, `notifySent` and `validConfiguration()`.
 *
 * @property-read bool $unavailable
 */
trait ManagesWizardRequests
{
    use SendsStockAlerts;

    /**
     * A signed-in member starts the back-in-stock form with the account e-mail (OTM-18); a typed address is kept.
     */
    private function prefillNotifyEmail(): void
    {
        $user = Auth::user();

        if ($this->notifyEmail === '' && $user instanceof User) {
            $this->notifyEmail = $user->email;
        }
    }

    /**
     * The "request a sample" button belongs next to the chosen fabric while sample sale is on and a sample exists for it (KAT-31).
     */
    #[Computed]
    public function sampleOffered(): bool
    {
        $fabric = $this->choices[OptionGroup::FABRIC_CODE] ?? null;

        return is_string($fabric) && app(FabricSamples::class)->isOffered($fabric);
    }

    /**
     * Puts one sample of the chosen fabric into the cart; the same action the `/samples/add` endpoint uses (KAT-31, KAT-32).
     */
    public function requestSample(): void
    {
        if ($this->throttled('wizard-sample:'.request()->ip(), 'wizard_price')) {
            return;
        }

        $fabric = $this->choices[OptionGroup::FABRIC_CODE] ?? null;
        $optionId = is_string($fabric) ? app(FabricSamples::class)->fabricOptionId($fabric) : null;
        $target = app(CurrentCart::class)->forWriting();

        try {
            app(AddFabricSample::class)->handle($target['cart'], $optionId, $target['user'], $target['token']);
        } catch (SampleOrderException $exception) {
            $this->dispatch('toast', message: $exception->getMessage());

            return;
        }

        $this->dispatch('cart-updated');
        $this->dispatch('analytics', payload: app(EcommerceEvents::class)->sampleRequested((string) $fabric));
        $this->dispatch('toast', message: __('product_extras.sample_added'));
    }

    /**
     * OTM-18: only a valid configuration that cannot be sold now, and only while the automation is on, offers the notification (OTM-27).
     */
    #[Computed]
    public function unavailable(): bool
    {
        if (app(AutomationSettings::class)->back_in_stock_enabled !== true) {
            return false;
        }

        $configuration = $this->validConfiguration();

        return $configuration instanceof ValidConfiguration && ! app(StockAvailability::class)->isSellable($configuration);
    }

    protected function stockAlertConfiguration(): ?ValidConfiguration
    {
        $configuration = $this->validConfiguration();

        return $this->unavailable ? $configuration : null;
    }

    /**
     * Counts one write action (a sample) against a named limiter and tells the visitor when the limit is reached (RD-M3-017).
     */
    private function throttled(string $key, string $limiter): bool
    {
        $limit = app(RateLimits::class)->values($limiter);

        if (RateLimiter::tooManyAttempts($key, $limit['max'])) {
            $this->dispatch('toast', message: RetryAfter::append((string) __('store.form.too_many'), $key), type: 'error');

            return true;
        }

        RateLimiter::hit($key, $limit['decay_seconds']);

        return false;
    }
}
