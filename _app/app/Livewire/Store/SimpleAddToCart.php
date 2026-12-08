<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Actions\Cart\AddConfiguredLine;
use App\Data\Pricing\PriceRequest;
use App\Data\Pricing\ValidConfiguration;
use App\Enums\ProductType;
use App\Exceptions\Cart\SampleOrderException;
use App\Exceptions\Inventory\InsufficientStockException;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Livewire\Concerns\AnnouncesCartAddition;
use App\Livewire\Concerns\SendsStockAlerts;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Catalog\WizardCatalog;
use App\Services\Inventory\StockAvailability;
use App\Services\Pricing\ConfigurationValidator;
use App\Services\Security\RateLimits;
use App\Services\Security\RetryAfter;
use App\Settings\AutomationSettings;
use App\Settings\InventorySettings;
use App\Settings\PricingSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * "Add to cart" of the products without a wizard (SHB-01): a ready-stock product takes its variant and quantity, a fabric sample
 * and a service go straight into the cart. The server validates and prices the line like every other one.
 *
 * @property-read Product $product
 * @property-read Collection<int, ProductVariant> $variants
 * @property-read bool $soldOut
 */
final class SimpleAddToCart extends Component
{
    use AnnouncesCartAddition;
    use SendsStockAlerts;

    #[Locked]
    public int $productId;

    public ?int $variantId = null;

    public int $quantity = 1;

    public string $notifyEmail = '';

    public bool $notifySent = false;

    public function mount(int $productId): void
    {
        $this->productId = $productId;
        $this->variantId = $this->variants->first()?->id;
        $user = Auth::user();
        $this->notifyEmail = $user instanceof User ? $user->email : '';
    }

    #[Computed]
    public function product(): Product
    {
        return Product::findOrFail($this->productId);
    }

    /**
     * @return Collection<int, ProductVariant>
     */
    #[Computed]
    public function variants(): Collection
    {
        return app(WizardCatalog::class)->activeVariants($this->productId);
    }

    public function asksQuantity(): bool
    {
        return $this->product->type === ProductType::Standard;
    }

    /**
     * Whether the chosen variant and quantity cannot be sold now (STK-27); never while orders are taken without stock (STK-34).
     */
    #[Computed]
    public function soldOut(): bool
    {
        if (app(InventorySettings::class)->allow_backorder) {
            return false;
        }

        $configuration = $this->configuration();

        return $configuration instanceof ValidConfiguration && ! app(StockAvailability::class)->isSellable($configuration);
    }

    /**
     * Whether the sold-out product offers to tell the visitor when it is back (OTM-18, OTM-27).
     */
    public function offersStockNotice(): bool
    {
        return app(AutomationSettings::class)->back_in_stock_enabled === true;
    }

    protected function stockAlertConfiguration(): ?ValidConfiguration
    {
        $configuration = $this->configuration();

        return $this->offersStockNotice() && $this->soldOut ? $configuration : null;
    }

    public function changeQuantity(int $delta): void
    {
        $this->quantity = min(max(1, $this->quantity + $delta), app(PricingSettings::class)->max_quantity);
    }

    public function addToCart(): void
    {
        $limit = app(RateLimits::class)->values('wizard_price');
        $key = 'simple-add:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, $limit['max'])) {
            $this->dispatch('toast', message: RetryAfter::append((string) __('store.form.too_many'), $key), type: 'error');

            return;
        }

        RateLimiter::hit($key, $limit['decay_seconds']);

        try {
            $configuration = app(ConfigurationValidator::class)->validate($this->priceRequest());
            $added = app(AddConfiguredLine::class)->handle($configuration);
        } catch (InvalidConfigurationException $exception) {
            $this->dispatch('toast', message: __('store.configuration.'.$exception->errors[0]->code->value, $exception->errors[0]->parameters), type: 'error');

            return;
        } catch (SampleOrderException $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');

            return;
        } catch (InsufficientStockException) {
            $this->dispatch('toast', message: __('store.checkout.out_of_stock'), type: 'error');

            return;
        }

        $this->announceCartAddition($this->product, $configuration, $added['line']);
    }

    private function priceRequest(): PriceRequest
    {
        return new PriceRequest($this->productId, $this->variantId, null, null, [], $this->asksQuantity() ? $this->quantity : 1);
    }

    /**
     * The chosen line as the server accepts it; null while it is not a valid choice (adding it then says why).
     */
    private function configuration(): ?ValidConfiguration
    {
        try {
            return app(ConfigurationValidator::class)->validate($this->priceRequest());
        } catch (InvalidConfigurationException) {
            return null;
        }
    }

    public function render(): View
    {
        return view('livewire.store.simple-add-to-cart');
    }
}
