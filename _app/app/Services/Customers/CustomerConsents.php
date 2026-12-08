<?php

declare(strict_types=1);

namespace App\Services\Customers;

use App\Models\Customer;
use App\Services\Identity\EmailKey;
use App\Services\Localization\ShopClock;
use Illuminate\Support\Facades\DB;

/**
 * Current commercial-message permission per channel for the 360 view: the latest ledger row per channel and recipient
 * wins (SMK-08); a customer with no row has never decided.
 */
final readonly class CustomerConsents
{
    /**
     * @return list<array{channel: string, action: string, source: string, at: string}>
     */
    public function current(Customer $customer): array
    {
        $keys = array_values(array_filter([EmailKey::of($customer->email), $customer->phone]));
        $rows = DB::table('consents')->where(static function ($query) use ($customer, $keys): void {
            $query->where('user_id', $customer->id)->orWhereIn('recipient_key', $keys);
        })->orderBy('occurred_at')->orderBy('id')->get(['channel', 'action', 'source', 'occurred_at']);

        $latest = [];

        foreach ($rows as $row) {
            $latest[(string) $row->channel] = ['channel' => (string) $row->channel, 'action' => (string) $row->action, 'source' => $this->sourceLabel((string) $row->source), 'at' => app(ShopClock::class)->panelDateTime($row->occurred_at.' UTC')];
        }

        ksort($latest);

        return array_values($latest);
    }

    /**
     * Where the choice came from, in words staff read; a source without a label keeps its key.
     */
    private function sourceLabel(string $source): string
    {
        $key = 'order_ops.consent_sources.'.$source;

        return trans()->has($key) ? (string) __($key) : $source;
    }
}
