<?php

declare(strict_types=1);

namespace App\Services\Purchasing;

use App\Enums\PurchaseOrderStatus;
use App\Services\Localization\ShopClock;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Which sent orders still owe goods, by the day each open line was promised (the line's day, else the order's), and whether
 * a customer is waiting for what they carry (docs/06-panels/blueprints/admin-purchasing.md, AT-03).
 */
final class PurchaseDeliveryWatch
{
    private const int WEEK_DAYS = 7;

    /** @var list<int>|null */
    private ?array $overdue = null;

    public function __construct(private readonly ShopClock $clock) {}

    public function overdue(Builder $orders): Builder
    {
        $today = $this->clock->today();

        return $this->owing($orders, static fn (Builder $lines) => $lines->whereRaw('coalesce(open.expected_date, purchase_orders.expected_date) < ?', [$today]));
    }

    public function dueThisWeek(Builder $orders): Builder
    {
        $today = $this->clock->today();
        $until = CarbonImmutable::parse($today)->addDays(self::WEEK_DAYS)->toDateString();

        return $this->owing($orders, static fn (Builder $lines) => $lines->whereRaw('coalesce(open.expected_date, purchase_orders.expected_date) >= ?', [$today])->whereRaw('coalesce(open.expected_date, purchase_orders.expected_date) < ?', [$until]));
    }

    public function isOverdue(int $orderId): bool
    {
        $this->overdue ??= array_values($this->overdue(DB::table('purchase_orders'))->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all());

        return in_array($orderId, $this->overdue, true);
    }

    public function customerWaits(int $orderId): bool
    {
        return DB::table('purchase_order_items as open')->join('material_shortages as s', 's.material_id', '=', 'open.material_id')
            ->where('open.purchase_order_id', $orderId)->where('s.status', 'open')->whereRaw('open.received_qty + open.cancelled_qty < open.ordered_qty')->exists();
    }

    /**
     * @param  callable(Builder): mixed  $when
     */
    private function owing(Builder $orders, callable $when): Builder
    {
        return $orders->whereIn('purchase_orders.status', [PurchaseOrderStatus::Sent->value, PurchaseOrderStatus::PartiallyReceived->value])
            ->whereExists(static function (Builder $lines) use ($when): void {
                $lines->selectRaw('1')->from('purchase_order_items as open')->whereColumn('open.purchase_order_id', 'purchase_orders.id')->whereRaw('open.received_qty + open.cancelled_qty < open.ordered_qty');
                $when($lines);
            });
    }
}
