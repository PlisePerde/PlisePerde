<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Data\Checkout\CartReductions;
use App\Data\Media\ResponsiveImage;
use App\Enums\ProductType;
use App\Exceptions\Cart\CartVersionConflictException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\Cart\CartAmounts;
use App\Services\Cart\CartLineDetails;
use App\Services\Cart\CartLineIssues;
use App\Services\Cart\CartLineLinks;
use App\Services\Cart\CartLineUndo;
use App\Services\Cart\CartService;
use App\Services\Cart\CartStock;
use App\Services\Cart\CurrentCart;
use App\Services\Checkout\CartDiscountSummary;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\SizeFormatter;
use App\Services\Pricing\PriceDisplay;
use App\ValueObjects\Money;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;

/**
 * Shared behaviour of the mini cart and the cart page: read the visitor's cart, list its lines with stored quotes,
 * change a quantity through the cart service and announce it with cart-updated.
 *
 * @property-read Cart|null $cart
 * @property-read int $count
 * @property-read Collection<int, CartItem> $cartItems
 * @property-read Collection<int, Product> $lineProducts
 */
trait ManagesCartLines
{
    #[On('cart-updated')]
    public function refreshCart(): void
    {
        $this->forgetCart();
    }

    /**
     * Drops everything read from the cart so the next read sees the stored cart again.
     */
    protected function forgetCart(): void
    {
        unset($this->cart, $this->count, $this->cartItems, $this->lineProducts);
    }

    public function setQuantity(int $itemId, int $quantity): void
    {
        $cart = $this->cart;

        if (! $cart instanceof Cart) {
            return;
        }

        $item = CartItem::inCart($itemId, $cart->id);

        if ($item instanceof CartItem && ! app(CartStock::class)->coversQuantity($cart, $item, $quantity)) {
            $this->dispatch('toast', message: __('store.checkout.out_of_stock'), type: 'error');

            return;
        }

        $this->removedName = null;

        if ($item instanceof CartItem) {
            $current = app(CurrentCart::class)->forWriting();
            // A removal is remembered so that it can be taken back.
            $removed = $quantity <= 0 ? app(CartLineUndo::class)->snapshot($cart, $item) : null;
            $name = $removed === null ? null : (string) ($this->lineProducts->get($item->product_id)?->translated('name', app()->getLocale()) ?? '');

            try {
                app(CartService::class)->changeQuantity($cart, $item, $quantity, $current['user'], $current['token']);

                if ($removed !== null) {
                    app(CartLineUndo::class)->remember($removed);
                    $this->removedName = $name;
                }
            } catch (CartVersionConflictException) {
                // The cart moved under this tab (another tab or device): the page shows the current cart again (SPT-03).
                $this->dispatch('toast', message: __('checkout_flow.cart_changed'), type: 'error');
            }
        }

        $this->refreshCart();
        $this->dispatch('cart-updated');
    }

    /** The line just taken out, named so the visitor knows what "undo" brings back. */
    #[Locked]
    public ?string $removedName = null;

    public function undoRemoval(): void
    {
        $this->removedName = null;
        $cart = $this->cart;

        if ($cart instanceof Cart) {
            try {
                app(CartLineUndo::class)->restore($cart);
            } catch (CartVersionConflictException) {
                $this->dispatch('toast', message: __('checkout_flow.cart_changed'), type: 'error');
            }
        }

        $this->refreshCart();
        $this->dispatch('cart-updated');
    }

    /**
     * The cart's lines in order, read once per request for the lines, the subtotal and the checkout totals.
     *
     * @return Collection<int, CartItem>
     */
    #[Computed]
    public function cartItems(): Collection
    {
        $cart = $this->cart;

        return $cart instanceof Cart ? $cart->orderedItems() : new Collection;
    }

    /**
     * The products of the cart's lines with their translations, in one query and keyed by product id.
     *
     * @return Collection<int, Product>
     */
    #[Computed]
    public function lineProducts(): Collection
    {
        return Product::keyedWithTranslations($this->cartItems->pluck('product_id')->unique()->values()->all());
    }

    #[Computed]
    public function cart(): ?Cart
    {
        return app(CurrentCart::class)->find();
    }

    #[Computed]
    public function count(): int
    {
        return app(CurrentCart::class)->count();
    }

    /**
     * Whether any line no longer holds; checkout is closed until the customer fixes or removes it (T-2.6.09).
     */
    public function hasIssues(): bool
    {
        return array_filter($this->lines(), static fn (array $line): bool => $line['issue'] !== null) !== [];
    }

    /**
     * Lines whose price moved when the cart was reopened from a reminder (OTM-38).
     *
     * @var list<int>
     */
    #[Locked]
    public array $repricedItemIds = [];

    /**
     * @return list<array{picture: ResponsiveImage|null, colour: string|null, choices: list<string>, id: int, name: string, quantity: int, size: string|null, sizeLabelled: HtmlString|null, roomLabelled: HtmlString|null, unit: string, line: string, dealer: bool, service: bool, exempt: bool, priceChanged: bool, issue: string|null, fixUrl: string|null, priceUpdated: string|null, editUrl: string|null, room: string|null, keepUrl: string|null}>
     */
    public function lines(): array
    {
        $cart = $this->cart;

        if (! $cart instanceof Cart) {
            return [];
        }

        $formatter = app(MoneyFormatter::class);
        $locale = app()->getLocale();
        $sizes = app(SizeFormatter::class);
        $lines = [];

        $issues = app(CartLineIssues::class)->forCart($cart, $locale);
        $display = app(PriceDisplay::class);
        $zone = $display->zone($cart);
        $links = app(CartLineLinks::class);
        $details = app(CartLineDetails::class)->for($this->cartItems, $this->lineProducts, $locale);

        foreach ($this->cartItems as $item) {
            $product = $this->lineProducts->get($item->product_id);
            $amounts = app(CartAmounts::class);

            $lines[] = [
                'id' => $item->id,
                ...$details[$item->id],
                'name' => $product instanceof Product ? (string) ($product->translated('name', $locale) ?? '') : '',
                'quantity' => $item->quantity,
                // A sample set is one parcel of swatches, never ordered twice: the line has no quantity, only a remove (spec 100 §8).
                'sample' => $product instanceof Product && $product->type === ProductType::FabricSample,
                'size' => $item->width_mm === null ? null : $sizes->centimetreSize($item->width_mm, (int) $item->height_mm, $locale),
                'sizeLabelled' => $item->width_mm === null ? null : $sizes->labelledCentimetreSize($item->width_mm, (int) $item->height_mm, $locale),
                'unit' => $this->lineAmount($display->money($amounts->unit($item, $product, $zone), $zone), $product, $locale),
                'line' => $this->lineAmount($display->money($amounts->line($item, $product, $zone), $zone), $product, $locale),
                'dealer' => $amounts->isDealerPriced($item),
                'service' => $item->parent_line_hash !== null,
                'exempt' => $product instanceof Product && $product->type->isWithdrawalExempt(),
                'priceChanged' => in_array($item->id, $this->repricedItemIds, true),
                'issue' => isset($issues[$item->id]) ? (string) __('store.configuration.'.$issues[$item->id]['error']->code->value, $issues[$item->id]['error']->parameters) : $this->lineNotice($item),
                'fixUrl' => $issues[$item->id]['fixUrl'] ?? null,
                // SPT-14, SPT-08: a line that was priced again says so, with the amount the customer saw before.
                'priceUpdated' => $item->previous_unit_price_minor === null || $item->previous_unit_price_minor === $item->quoted_unit_price_minor || ! $product instanceof Product ? null
                    : (string) __('checkout_flow.price_updated', ['old' => $formatter->format($display->money($display->shown($item->previous_unit_price_minor, $product, $zone, ownDisplay: false), $zone), $locale)]),
                'editUrl' => isset($issues[$item->id]) || ! $product instanceof Product ? null : $links->edit($item, $product, $locale),
                'room' => $item->room_label,
                'roomLabelled' => filled($item->room_label) ? $sizes->labelledRoom((string) $item->room_label, $locale) : null,
                // The address that rebuilds the line; "save for later" and sharing keep nothing but it.
                'keepUrl' => $item->parent_line_hash !== null || isset($issues[$item->id]) || ! $product instanceof Product ? null : $links->configuration($item, $locale),
            ];
        }

        return $lines;
    }

    /**
     * A page-specific reason a line stops the order (out of stock at confirmation, a service the address cannot get); none by default.
     */
    protected function lineNotice(CartItem $item): ?string
    {
        return null;
    }

    /**
     * The cart's items as the zone shows prices (with VAT added when the zone's prices include it).
     */
    public function subtotal(): string
    {
        $cart = $this->cart;
        $display = app(PriceDisplay::class);
        $zone = $display->zone($cart);
        $total = $cart instanceof Cart ? app(CartAmounts::class)->subtotal($this->cartItems, fn (CartItem $item): ?Product => $this->lineProducts->get($item->product_id), $zone) : 0;

        return app(MoneyFormatter::class)->format($display->money($total, $zone), app()->getLocale());
    }

    /**
     * The VAT of the cart and the amount with it, for a cart whose prices are listed without VAT (spec 070); null when the
     * prices already carry it or no VAT applies. Shipping is added at the payment step.
     *
     * @return array{vat: string, total: string}|null
     */
    public function vatSummary(): ?array
    {
        $cart = $this->cart;
        $display = app(PriceDisplay::class);

        if (! $cart instanceof Cart || $display->includesTax($zone = $display->zone($cart))) {
            return null;
        }

        $amounts = app(CartAmounts::class)->withVat($this->cartItems, fn (CartItem $item): ?Product => $this->lineProducts->get($item->product_id), $zone, $this->reductions());

        if ($amounts['vat'] <= 0) {
            return null;
        }

        $text = static fn (int $minor): string => app(MoneyFormatter::class)->format($display->money($minor, $zone), app()->getLocale());

        return ['vat' => $text($amounts['vat']), 'total' => $text($amounts['total'])];
    }

    /**
     * Whether any line is cut to a size the buyer typed, so the reminder about the measurements has something to say (a care set or a sample has no size).
     */
    public function hasMeasuredLines(): bool
    {
        return $this->cartItems->contains(static fn (CartItem $item): bool => $item->width_mm !== null);
    }

    /**
     * The subtotal after the campaigns and the coupon took their share; null while nothing is taken off, so the page shows no second figure.
     */
    public function discountedSubtotal(): ?string
    {
        $cart = $this->cart;
        $discount = $this->reductions()->discountShownMinor;

        if (! $cart instanceof Cart || $discount <= 0) {
            return null;
        }

        $display = app(PriceDisplay::class);
        $zone = $display->zone($cart);
        $subtotal = app(CartAmounts::class)->subtotal($this->cartItems, fn (CartItem $item): ?Product => $this->lineProducts->get($item->product_id), $zone);

        return app(MoneyFormatter::class)->format($display->money(max(0, $subtotal - $discount), $zone), app()->getLocale());
    }

    /**
     * The campaigns that apply to the cart, by name, with what each takes off (KMP-03), formatted for the page.
     *
     * @return list<array{title: string, amount: string|null}>
     */
    public function discountRows(): array
    {
        $display = app(PriceDisplay::class);
        $zone = $display->zone($this->cart);
        $formatter = app(MoneyFormatter::class);

        return array_map(static fn (array $row): array => [
            'title' => $row['title'],
            'amount' => $row['free_shipping'] ? null : $formatter->format($display->money($row['amount_minor'], $zone), app()->getLocale()),
        ], $this->reductions()->rows);
    }

    /**
     * What is taken off the cart now; the payment page overrides this with the chosen code, contact and carrier.
     */
    protected function reductions(): CartReductions
    {
        $cart = $this->cart;

        return $cart instanceof Cart ? app(CartDiscountSummary::class)->for($cart) : CartReductions::none();
    }

    /**
     * The words under the prices ("Fiyatlara KDV dâhildir." / "KDV hariç"), from the zone and the settings; null when none applies.
     */
    public function taxLabel(): ?string
    {
        $cart = $this->cart;
        $item = $this->cartItems->first();
        $product = $item === null ? null : $this->lineProducts->get($item->product_id);

        if (! $cart instanceof Cart || ! $product instanceof Product) {
            return null;
        }

        $display = app(PriceDisplay::class);

        return $display->label($display->zone($cart), $product, false);
    }

    /**
     * Told to a visitor of a foreign-currency zone while no exchange rate exists: the amounts are in the base currency (BLG-14a).
     */
    public function currencyNotice(): ?string
    {
        $display = app(PriceDisplay::class);
        $zone = $display->zone($this->cart);

        return $display->currencyUnavailable($zone) ? (string) __('currency.shown_in_base', ['currency' => $display->currencyCode($zone)]) : null;
    }

    /**
     * A fabric sample costs nothing and says so in words instead of "0 TL" (ADR-0832); every other line shows its amount.
     */
    private function lineAmount(Money $amount, ?Product $product, string $locale): string
    {
        return $amount->isZero() && $product instanceof Product && $product->type === ProductType::FabricSample
            ? (string) __('store.free_price')
            : app(MoneyFormatter::class)->format($amount, $locale);
    }
}
