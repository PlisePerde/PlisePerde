<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Models\Order;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ShopClock;
use Illuminate\Support\Facades\DB;

/**
 * Every payment attempt of an order, oldest first, with the payment deadline it still runs against. No provider secret or
 * reference is read here.
 */
final readonly class OrderPaymentHistory
{
    public function __construct(private ShopClock $clock, private MoneyFormatter $money) {}

    /**
     * @return list<array{at: string, provider: string, amount: string, status: string}>
     */
    public function of(Order $order): array
    {
        return array_values(DB::table('payment_attempts')->where('order_id', $order->id)->orderBy('id')->get(['provider', 'status', 'amount_minor', 'currency_code', 'created_at'])
            ->map(fn (object $attempt): array => [
                'at' => $this->clock->panelDateTime($attempt->created_at.' UTC'),
                'provider' => $this->providerLabel((string) $attempt->provider),
                'amount' => $this->money->formatMinor((int) $attempt->amount_minor, (string) $attempt->currency_code, app()->getLocale()),
                'status' => (string) __('order_payments.attempt_statuses.'.$attempt->status),
            ])->all());
    }

    /**
     * A provider code the panel has no name for (a fake or retired driver) is shown as it is.
     */
    private function providerLabel(string $provider): string
    {
        $key = 'order_payments.methods.'.$provider;

        return trans()->has($key) ? (string) __($key) : $provider;
    }
}
