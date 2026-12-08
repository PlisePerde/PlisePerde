<?php

declare(strict_types=1);

namespace App\Services\Purchasing;

use App\Enums\PurchaseOrderStatus;
use Illuminate\Support\Facades\DB;

/**
 * What is already on its way for a material, who waits for it and where it is bought: read once per material per request.
 */
final class MaterialSupplyStatus
{
    /** @var array<int, array{on_order: int, expected: string|null, waiting: int, supplier: string|null, lead_days: int|null}> */
    private array $read = [];

    /**
     * @return array{on_order: int, expected: string|null, waiting: int, supplier: string|null, lead_days: int|null}
     */
    public function of(int $materialId): array
    {
        return $this->read[$materialId] ??= $this->query($materialId);
    }

    /**
     * @return array{on_order: int, expected: string|null, waiting: int, supplier: string|null, lead_days: int|null}
     */
    private function query(int $materialId): array
    {
        $open = DB::table('purchase_order_items as i')->join('purchase_orders as p', 'p.id', '=', 'i.purchase_order_id')->where('i.material_id', $materialId)
            ->whereIn('p.status', [PurchaseOrderStatus::Sent->value, PurchaseOrderStatus::PartiallyReceived->value])->whereRaw('i.received_qty + i.cancelled_qty < i.ordered_qty')
            ->selectRaw('sum(i.ordered_qty - i.received_qty - i.cancelled_qty) as quantity, min(coalesce(i.expected_date, p.expected_date)) as expected')->first();
        $offer = DB::table('supplier_materials as sm')->join('suppliers as s', 's.id', '=', 'sm.supplier_id')->where('sm.material_id', $materialId)->whereIn('s.is_active', [true])
            ->orderByDesc('sm.is_preferred')->orderBy('sm.id')->first(['s.name', DB::raw('coalesce(sm.lead_days, s.default_lead_days) as lead_days')]);

        return [
            'on_order' => (int) ($open->quantity ?? 0),
            'expected' => isset($open->expected) ? substr((string) $open->expected, 0, 10) : null,
            'waiting' => (int) DB::table('material_shortages')->where('material_id', $materialId)->where('status', 'open')->sum('quantity'),
            'supplier' => $offer === null ? null : (string) $offer->name,
            'lead_days' => $offer?->lead_days === null ? null : (int) $offer->lead_days,
        ];
    }
}
