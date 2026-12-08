<?php

declare(strict_types=1);

namespace App\Services\Purchasing;

use App\Enums\PurchaseOrderStatus;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * A supplier's order history, delivery performance and what depends on it (docs/06-panels/blueprints/admin-purchasing.md,
 * AZ-03 and AZ-04). On time: a fully received order whose last receipt (reversals aside) fell no later than the latest day
 * promised on its lines, else on the order, in shop days.
 */
final readonly class SupplierRecord
{
    private const int RECENT = 10;

    public function __construct(private GeneralSettings $general, private PurchaseDeliveryWatch $watch) {}

    /**
     * @return array{open: int, overdue: int, judged: int, on_time: int, average_days: int|null}
     */
    public function performance(int $supplierId): array
    {
        $orders = static fn () => DB::table('purchase_orders')->where('purchase_orders.supplier_id', $supplierId);
        $judged = 0;
        $onTime = 0;
        $days = [];

        $received = $orders()->where('status', PurchaseOrderStatus::Received->value)->get(['id', 'ordered_at', 'expected_date']);

        foreach ($received as $order) {
            $arrived = DB::table('goods_receipts')->where(static fn ($receipts) => $receipts->where('purchase_order_id', $order->id)->orWhereIn('id', DB::table('goods_receipt_items')->where('purchase_order_id', $order->id)->select('goods_receipt_id')))->whereNull('reversed_at')->max('received_at');

            if ($arrived === null) {
                continue;
            }

            $arrivedDay = CarbonImmutable::parse((string) $arrived)->setTimezone($this->general->timezone)->startOfDay();

            if ($order->ordered_at !== null) {
                $sentDay = CarbonImmutable::parse((string) $order->ordered_at)->setTimezone($this->general->timezone)->startOfDay();
                $days[] = (int) $sentDay->diffInDays($arrivedDay);
            }

            $promised = DB::table('purchase_order_items')->where('purchase_order_id', $order->id)->max('expected_date') ?? $order->expected_date;

            if ($promised !== null) {
                $judged++;
                $onTime += $arrivedDay->toDateString() <= substr((string) $promised, 0, 10) ? 1 : 0;
            }
        }

        return [
            'open' => $orders()->whereIn('status', [PurchaseOrderStatus::Sent->value, PurchaseOrderStatus::PartiallyReceived->value])->count(),
            'overdue' => $this->watch->overdue($orders())->count(),
            'judged' => $judged,
            'on_time' => $onTime,
            'average_days' => $days === [] ? null : intdiv(array_sum($days) * 2 + count($days), 2 * count($days)),
        ];
    }

    /**
     * @return list<stdClass>
     */
    public function recentOrders(int $supplierId): array
    {
        return array_values(DB::table('purchase_orders')->where('supplier_id', $supplierId)->orderByDesc('id')->limit(self::RECENT)->get(['public_id', 'po_number', 'status', 'expected_date'])->all());
    }

    /**
     * Materials no other active supplier offers: switching this supplier off leaves them with nowhere to buy.
     *
     * @return list<string> material codes
     */
    public function onlySourceOf(int $supplierId): array
    {
        return array_values(DB::table('supplier_materials as own')->join('materials as m', 'm.id', '=', 'own.material_id')->where('own.supplier_id', $supplierId)->whereIn('m.is_active', [true])
            ->whereNotExists(static fn ($other) => $other->selectRaw('1')->from('supplier_materials as sm')->join('suppliers as s', 's.id', '=', 'sm.supplier_id')
                ->whereColumn('sm.material_id', 'own.material_id')->where('sm.supplier_id', '<>', $supplierId)->whereIn('s.is_active', [true]))
            ->orderBy('m.code_key')->pluck('m.code_key')->map(static fn (mixed $code): string => (string) $code)->all());
    }

    public function otherWithTaxNumber(string $taxNumber, ?int $supplierId): ?string
    {
        $name = DB::table('suppliers')->where('tax_number', $taxNumber)->when($supplierId !== null, static fn ($query) => $query->where('id', '<>', $supplierId))->value('name');

        return $name === null ? null : (string) $name;
    }
}
