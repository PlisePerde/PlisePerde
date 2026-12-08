<?php

declare(strict_types=1);

namespace App\Services\Invoicing;

use App\Enums\InvoiceStatus;
use App\Enums\OrderAddressKind;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Regions\BaseCurrency;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The sold orders that have no issued sale document yet (TCB-16, TCB-19): failed at the integrator, waiting for a manual
 * entry or approval, or without any document row at all (foreign currency orders until Q-15 is decided).
 */
final readonly class UninvoicedOrders
{
    public const string COUNT_CACHE_KEY = 'invoices:uninvoiced-count';

    private const int BATCH = 500;

    public function __construct(private BaseCurrency $baseCurrency, private InvoiceDestination $destination) {}

    /**
     * @return Builder<Order>
     */
    public function query(): Builder
    {
        return Order::query()
            ->whereIn('status', OrderStatus::soldValues())
            // A free order (a fabric sample, a warranty part) has nothing to invoice.
            ->where('total_minor', '>', 0)
            ->whereNotExists(static fn ($query) => $query->select(DB::raw(1))->from('invoices')->whereColumn('invoices.order_id', 'orders.id')->where('invoices.kind', 'sale')->where('invoices.status', InvoiceStatus::Issued->value));
    }

    /**
     * How many orders wait for a document, for the badge that every list render shows; kept for a short while so the
     * not-exists scan over orders does not run on every redraw.
     */
    public function waitingCount(): int
    {
        return (int) Cache::remember(self::COUNT_CACHE_KEY, config()->integer('panel_limits.invoices.uninvoiced_badge_seconds'), fn (): int => $this->query()->count());
    }

    /**
     * The list with the day the goods were handed over, the longest waiting first; orders not delivered yet come after them.
     *
     * @return Builder<Order>
     */
    public function oldestDeliveryFirst(): Builder
    {
        $query = $this->query();
        $query->addSelect(['shipping_country_code' => DB::table('order_addresses')->select('country_code')->whereColumn('order_addresses.order_id', 'orders.id')->where('kind', OrderAddressKind::Shipping->value)->limit(1)]);
        $query->addSelect(['sale_document_status' => DB::table('invoices')->select('status')->whereColumn('invoices.order_id', 'orders.id')->where('kind', 'sale')->orderByDesc('id')->limit(1)]);
        $query->addSelect(['orders.*', 'delivered_at' => DB::table('order_status_history')->selectRaw('min(occurred_at)')
            ->whereColumn('order_status_history.order_id', 'orders.id')->where('to_status', OrderStatus::Delivered->value)]);

        return $query;
    }

    /**
     * What is waiting for a document: the amounts per currency and how many orders wait for which reason (DN-03).
     *
     * @return array{totals: array<string, int>, reasons: array<string, int>}
     */
    public function summary(): array
    {
        $totals = [];
        $reasons = [];

        foreach ($this->query()->lazyById(self::BATCH) as $order) {
            $totals[$order->currency_code] = ($totals[$order->currency_code] ?? 0) + $order->total_minor;
            $reason = $this->reason($order);
            $reasons[$reason] = ($reasons[$reason] ?? 0) + 1;
        }

        ksort($totals);
        arsort($reasons);

        return ['totals' => $totals, 'reasons' => $reasons];
    }

    /**
     * The reason is worked out per order (it asks the destination rules), so a filter by it first finds the matching ids.
     *
     * @return list<int>
     */
    public function idsWithReason(string $reason): array
    {
        $ids = [];

        foreach ($this->query()->lazyById(self::BATCH) as $order) {
            if ($this->reason($order) === $reason) {
                $ids[] = $order->id;
            }
        }

        return $ids;
    }

    /**
     * Calendar days left to issue the document, counted in the shop's time zone from the delivery; negative once it is late.
     * Null while the order is not delivered.
     */
    public function daysLeft(?string $deliveredAtUtc, string $timezone): ?int
    {
        if ($deliveredAtUtc === null) {
            return null;
        }

        $due = CarbonImmutable::parse($deliveredAtUtc, 'UTC')->setTimezone($timezone)->startOfDay()->addDays(config()->integer('invoicing.issue_deadline_days'));

        return (int) CarbonImmutable::now($timezone)->startOfDay()->diffInDays($due, false);
    }

    public const array REASONS = ['failed', 'approval', 'pending', 'missing', 'foreign_currency'];

    /**
     * Why the order still has no document, as a key of `lang/tr/admin_uninvoiced.php` (`reasons`).
     */
    public function reason(Order $order): string
    {
        if (! $this->baseCurrency->is($order->currency_code)) {
            return 'foreign_currency';
        }

        // The list reads the latest document state with its rows; a single order asks for it here.
        $status = array_key_exists('sale_document_status', $order->getAttributes())
            ? $order->getAttribute('sale_document_status')
            : DB::table('invoices')->where('order_id', $order->id)->where('kind', 'sale')->orderByDesc('id')->value('status');

        return match (true) {
            $status === InvoiceStatus::Failed->value => 'failed',
            $this->destination->needsApproval($order) => 'approval',
            $status !== null => 'pending',
            default => 'missing',
        };
    }
}
