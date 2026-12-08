<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Models\Order;
use App\Services\Security\RateLimits;
use App\Services\Security\RetryAfter;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;

/**
 * The shared guard of the order page panels. The order id is locked, so the browser cannot point an action at another order; the
 * page that renders a panel has already checked ownership or the signed order link (SPR-09, IAD-14). Writes pass the shared
 * `forms` limiter. A panel acts for the order's own account, if it has one.
 */
trait GuardsOrderPanel
{
    #[Locked]
    public int $orderId = 0;

    public ?string $message = null;

    public bool $failed = false;

    protected function order(): Order
    {
        return Order::findOrFail($this->orderId);
    }

    protected function throttled(string $action): bool
    {
        $limits = app(RateLimits::class)->values('forms');
        $key = $action.':'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, $limits['max'])) {
            $this->fail(RetryAfter::append((string) __('store.order_page.too_many'), $key));

            return true;
        }

        RateLimiter::hit($key, $limits['decay_seconds']);

        return false;
    }

    protected function succeed(string $message): void
    {
        $this->failed = false;
        $this->message = $message;
    }

    protected function fail(string $message): void
    {
        $this->failed = true;
        $this->message = $message;
    }
}
