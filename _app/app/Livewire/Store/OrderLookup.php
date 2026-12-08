<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Livewire\Concerns\GuardsAgainstBots;
use App\Models\Order;
use App\Services\Orders\OrderContactMatcher;
use App\Services\Orders\OrderLinks;
use App\Services\Orders\OrderNumberFormat;
use App\Services\Security\RateLimits;
use App\Services\Security\RetryAfter;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/**
 * Guest order lookup: order number plus the e-mail or phone given at checkout. A wrong pair and an unknown number
 * answer the same way, and attempts are rate limited (order_lookup).
 */
final class OrderLookup extends Component
{
    use GuardsAgainstBots;

    public string $orderNumber = '';

    public string $contact = '';

    public ?string $failure = null;

    /** Trap field a person never sees or fills (SEC-14). */
    public string $website = '';

    /**
     * Errors name a field by the label the form shows, not by the shared "contact" attribute of the validation file.
     *
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'orderNumber' => (string) __('store.order_thanks.number'),
            'contact' => (string) __('store.lookup.contact'),
        ];
    }

    public function search(): void
    {
        $this->validate(['orderNumber' => ['required', 'string', 'max:20'], 'contact' => ['required', 'string', 'max:254']]);
        $this->failure = null;

        if ($this->botTrapped()) {
            $this->failure = (string) __('store.lookup.not_found');

            return;
        }

        if ($this->submittedTooFast()) {
            return;
        }

        $limits = app(RateLimits::class)->values('order_lookup');
        $key = 'order-lookup:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, $limits['max'])) {
            $this->failure = RetryAfter::append((string) __('store.lookup.too_many'), $key);

            return;
        }

        RateLimiter::hit($key, $limits['decay_seconds']);

        // A bot that filled the trap gets the same answer as a wrong pair and no lookup happens.
        if ($this->website !== '') {
            $this->failure = (string) __('store.lookup.not_found');

            return;
        }

        $number = app(OrderNumberFormat::class)->normalize($this->orderNumber);
        $order = $number === null ? null : Order::findByNumber($number);
        $contact = trim($this->contact);

        if (! $order instanceof Order || ! app(OrderContactMatcher::class)->matches($order, $contact)) {
            $this->failure = (string) __('store.lookup.not_found');

            return;
        }

        $this->redirect(app(OrderLinks::class)->signed($order));
    }

    public function render(): View
    {
        return view('livewire.store.order-lookup');
    }
}
