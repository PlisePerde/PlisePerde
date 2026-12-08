<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Actions\Orders\ReturnOrderToCart;
use App\Enums\BankTransferStatus;
use App\Exceptions\Orders\InvalidOrderTransitionException;
use App\Models\Order;
use App\Services\Orders\CustomerOrderCancellation;
use App\Services\Payments\BankTransferReceipts;
use App\Services\Routing\StorePages;
use App\Services\Security\RateLimits;
use App\Services\Security\RetryAfter;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * "Cancel order" on the order page (SPR-18, SPR-19): cancels an unpaid order at once, or sends a request for a paid one. The order id
 * is locked and the page that renders this panel has already checked the order link or ownership; the shared `forms` limiter slows floods.
 */
final class OrderCancelPanel extends Component
{
    #[Locked]
    public int $orderId = 0;

    public string $reason = '';

    public ?string $message = null;

    public bool $failed = false;

    /** The in-page "are you sure" step that stands in for the browser's confirm() dialog. */
    public bool $confirming = false;

    public function askCancel(): void
    {
        $this->confirming = true;
    }

    public function keepOrder(): void
    {
        $this->confirming = false;
    }

    public function cancel(): void
    {
        $this->confirming = false;

        if ($this->tooMany()) {
            return;
        }

        try {
            app(CustomerOrderCancellation::class)->cancelUnpaid($this->order(), Auth::id() === null ? null : (int) Auth::id());
            $this->js('window.location.reload()');
        } catch (InvalidOrderTransitionException) {
            $this->fail('order_page.cancel_unavailable');
        }
    }

    /**
     * SPT-39: the unpaid card order goes back into the cart to be changed.
     */
    public function returnToCart(): void
    {
        if ($this->tooMany()) {
            return;
        }

        try {
            app(ReturnOrderToCart::class)->handle($this->order(), Auth::id() === null ? null : (int) Auth::id());
        } catch (InvalidOrderTransitionException) {
            $this->fail('order_page.cancel_unavailable');

            return;
        }

        $this->dispatch('cart-updated');

        $this->redirect(app(StorePages::class)->url('cart'));
    }

    public function requestCancellation(): void
    {
        $this->validate(['reason' => ['nullable', 'string', 'max:500']]);

        if ($this->tooMany()) {
            return;
        }

        if (app(CustomerOrderCancellation::class)->request($this->order(), $this->reason)) {
            $this->failed = false;
            $this->message = (string) __('store.order_page.cancel_requested');

            return;
        }

        $this->fail('order_page.cancel_unavailable');
    }

    public function render(): View
    {
        $order = $this->order();

        return view('livewire.store.order-cancel-panel', ['action' => app(CustomerOrderCancellation::class)->action($order), 'canReturn' => app(ReturnOrderToCart::class)->isOffered($order), 'transferReported' => (app(BankTransferReceipts::class)->latestState($order->id)['status'] ?? null) === BankTransferStatus::TransferReceived->value]);
    }

    private function order(): Order
    {
        return Order::findOrFail($this->orderId);
    }

    private function tooMany(): bool
    {
        $limits = app(RateLimits::class)->values('forms');
        $key = 'order-cancel:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, $limits['max'])) {
            $this->fail('order_page.too_many');
            $this->message = RetryAfter::append((string) $this->message, $key);

            return true;
        }

        RateLimiter::hit($key, $limits['decay_seconds']);

        return false;
    }

    private function fail(string $key): void
    {
        $this->failed = true;
        $this->message = (string) __('store.'.$key);
    }
}
