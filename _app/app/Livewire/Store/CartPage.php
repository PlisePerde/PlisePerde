<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Exceptions\Cart\CartVersionConflictException;
use App\Livewire\Concerns\EntersCartCoupon;
use App\Livewire\Concerns\ManagesCartLines;
use App\Livewire\Concerns\ShowsGroupChangeNotice;
use App\Models\Cart;
use App\Models\CartItem;
use App\Rules\PlainText;
use App\Services\Automations\RestoredCartCheck;
use App\Services\Cart\CartPriceCheck;
use App\Services\Cart\CartService;
use App\Services\Cart\CurrentCart;
use App\Services\Cart\FreeShippingProgress;
use App\Services\Offers\OfferService;
use App\Services\Payments\WhatsAppOrderLink;
use App\Services\Production\DeliveryDateEstimator;
use App\Settings\CartSettings;
use App\Settings\CheckoutSettings;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;

/**
 * The /sepet/ page (page-map): lines, quantities, subtotal. Prices are the stored quotes; checkout recalculates (SCO-01).
 */
final class CartPage extends Component
{
    use EntersCartCoupon, ManagesCartLines {
        EntersCartCoupon::reductions insteadof ManagesCartLines;
    }
    use ShowsGroupChangeNotice;

    /** `cart_items.room_label` length. */
    private const int ROOM_NAME_LENGTH = 120;

    public string $note = '';

    /** How many lines a sign-in merge cut to the line limit, told once (SPT-13). */
    public int $cappedByMerge = 0;

    public function mount(): void
    {
        $this->refreshStaleQuotes();
        $this->cappedByMerge = (int) session()->pull(CurrentCart::MERGE_CAPPED_SESSION_KEY, 0);
        $this->note = (string) $this->cart?->customer_note;
        $this->takeGroupChangeNotice($this->cart);
        $this->repricedItemIds = array_values(array_map(intval(...), (array) session()->pull(RestoredCartCheck::SESSION_KEY, [])));
    }

    public function saveNote(): void
    {
        $this->validate(['note' => ['nullable', 'string', 'max:'.app(CheckoutSettings::class)->order_note_max_length, new PlainText]]);
        $cart = $this->cart;

        if ($cart instanceof Cart) {
            $current = app(CurrentCart::class)->forWriting();
            try {
                app(CartService::class)->setNote($cart, $this->note, $current['user'], $current['token']);
            } catch (CartVersionConflictException) {
                $this->dispatch('toast', message: __('checkout_flow.cart_changed'), type: 'error');
            }

            $this->forgetCart();
        }
    }

    public function roomNamesShown(): bool
    {
        return app(CartSettings::class)->room_names_enabled;
    }

    /**
     * @return list<string> the names the shop offers while the customer types, in the page language
     */
    public function roomSuggestions(): array
    {
        $text = app(CartSettings::class)->room_suggestions[app()->getLocale()] ?? '';

        return array_values(array_filter(array_map(trim(...), explode(',', $text)), static fn (string $name): bool => $name !== ''));
    }

    public function nameRoom(int $itemId, string $name): void
    {
        abort_unless($this->roomNamesShown(), 404);
        $field = 'room-'.$itemId;
        $this->resetErrorBag($field);
        $checked = Validator::make(['name' => $name], ['name' => ['nullable', 'string', 'max:'.self::ROOM_NAME_LENGTH, new PlainText]], attributes: ['name' => __('store.cart.room')]);

        if ($checked->fails()) {
            $this->addError($field, (string) $checked->errors()->first('name'));

            return;
        }

        $cart = $this->cart;
        $item = $cart instanceof Cart ? CartItem::inCart($itemId, $cart->id) : null;

        if (! $cart instanceof Cart || ! $item instanceof CartItem) {
            return;
        }

        $current = app(CurrentCart::class)->forWriting();

        try {
            app(CartService::class)->nameRoom($cart, $item, $name, $current['user'], $current['token']);
        } catch (CartVersionConflictException) {
            $this->dispatch('toast', message: __('checkout_flow.cart_changed'), type: 'error');
        }

        $this->forgetCart();
    }

    /**
     * Opening the cart checks every price again (SPT-08): a line whose price moved is priced again and marked "price updated".
     */
    private function refreshStaleQuotes(): void
    {
        $cart = $this->cart;

        if ($cart instanceof Cart && app(CartPriceCheck::class)->isStale($cart)) {
            app(CartService::class)->reprice($cart);
            $this->forgetCart();
        }
    }

    /**
     * What the free-shipping bar needs: the threshold of the cart currency and the discounted total measured against it; null without a threshold.
     *
     * @return array{thresholdMinor: int, currentMinor: int, currency: string}|null
     */
    public function shippingBar(): ?array
    {
        $cart = $this->cart;

        if (! $cart instanceof Cart) {
            return null;
        }

        $progress = app(FreeShippingProgress::class)->for($cart, $this->appliedCoupon);

        return $progress === null ? null : ['thresholdMinor' => $progress['threshold_minor'], 'currentMinor' => $progress['current_minor'], 'currency' => $cart->currency_code];
    }

    /**
     * Cross-sell / upsell offers for the cart lines (KMP-40); each is counted once per session and day (KMP-45).
     *
     * @return list<array{id: int, title: string, body: string|null, url: string, discount: string|null}>
     */
    public function offers(): array
    {
        $cart = $this->cart;

        if (! $cart instanceof Cart) {
            return [];
        }

        $service = app(OfferService::class);
        $offers = $service->forCart($cart, app()->getLocale());
        $service->recordImpressions(array_column($offers, 'id'), session()->driver());

        return $offers;
    }

    /**
     * The dates the delivery estimate of the cart is written from, from the one shared estimator (MSF-26); null when no date can be promised.
     *
     * @return array{earliest: CarbonImmutable, latest: CarbonImmutable}|null
     */
    public function deliveryRange(): ?array
    {
        $cart = $this->cart;

        return $cart instanceof Cart ? app(DeliveryDateEstimator::class)->rangeForCart($cart) : null;
    }

    /**
     * Zones without domestic payment methods may order by WhatsApp instead (ODM-41, ODM-42).
     */
    public function whatsAppAvailable(): bool
    {
        $cart = $this->cart;

        return $cart instanceof Cart && app(WhatsAppOrderLink::class)->isAvailable($cart);
    }

    /**
     * Records that the customer started a WhatsApp order and sends them to the chat with the cart in the message.
     */
    public function orderViaWhatsApp(): void
    {
        $cart = $this->cart;
        $link = $cart instanceof Cart ? app(WhatsAppOrderLink::class)->start($cart) : null;

        if ($link !== null) {
            $this->redirect($link);
        }
    }

    public function render(): View
    {
        return view('livewire.store.cart-page');
    }
}
