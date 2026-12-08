<?php

declare(strict_types=1);

namespace App\Services\Purchasing;

use App\Enums\PurchaseOrderStatus;
use App\Exceptions\Purchasing\PurchasingException;
use App\Settings\PurchasingSettings;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Purchase suggestions for materials running low (docs/03-domain/purchasing.md §2, SAT-22…SAT-25). Target = the low-stock
 * threshold × `purchasing.reorder_multiplier`, plus the expected use during the supplier's lead time (average daily issue over
 * the last `purchasing.consumption_window_days` days) plus the open backorder shortages (STK-34). Shortage = target − (available + already on order). A suggestion is at
 * least the supplier's minimum order, rounded up to its pack multiple (else to the minimum order itself). Suggestions are grouped by the preferred supplier and never become an order by themselves.
 */
final readonly class PurchaseSuggestions
{
    private const int COST_SCALE = 8;

    public function __construct(private PurchasingSettings $settings, private PurchaseFxRate $rates) {}

    /**
     * @return list<array{supplier_id: int, supplier: string, items: list<array{material_id: int, code: string, name: string, unit: string, available: int, on_order: int, quantity: int, base: int, lead_use: int, backorder: int, lead_days: int, shortage: int, rounded: bool, estimate_minor: int, currency_code: string}>}>
     */
    public function compute(): array
    {
        return $this->analyse()['groups'];
    }

    /**
     * The suggestions, and apart from them the short materials no active supplier offers: those never become an order (SAT-24).
     *
     * @return array{
     *     groups: list<array{supplier_id: int, supplier: string, items: list<array{material_id: int, code: string, name: string, unit: string, available: int, on_order: int, quantity: int, base: int, lead_use: int, backorder: int, lead_days: int, shortage: int, rounded: bool, estimate_minor: int, currency_code: string}>}>,
     *     unsupplied: list<array{material_id: int, code: string, name: string, unit: string, shortage: int}>
     * }
     */
    public function analyse(): array
    {
        $materials = DB::table('materials as m')->join('inventory_levels as l', 'l.material_id', '=', 'm.id')->where('m.is_active', true)->where(static function (Builder $query): void {
            $query->whereNotNull('m.low_stock_threshold_qty')->orWhereNotNull('m.reorder_level_qty')->orWhereExists(static fn (Builder $open) => $open->selectRaw('1')->from('material_shortages as s')->whereColumn('s.material_id', 'm.id')->where('s.status', 'open'));
        })->orderBy('m.code_key')
            ->get(['m.id', 'm.code_key', 'm.name', 'm.unit', 'm.low_stock_threshold_qty', 'm.reorder_level_qty', 'l.on_hand_qty', 'l.reserved_qty']);

        $ids = array_values(array_map(static fn (stdClass $material): int => (int) $material->id, $materials->all()));
        $offers = $this->offers($ids);
        $onOrder = $this->onOrder($ids);
        $backordered = $this->backordered($ids);
        $issued = $this->issued($ids);
        $groups = [];
        $unsupplied = [];

        foreach ($materials as $material) {
            $id = (int) $material->id;
            $supplier = $this->preferredSupplier($offers[$id] ?? collect());
            $available = (int) $material->on_hand_qty - (int) $material->reserved_qty;
            $open = $onOrder[$id] ?? 0;
            $threshold = (int) ($material->low_stock_threshold_qty ?? $material->reorder_level_qty ?? 0);
            $short = $backordered[$id] ?? 0;
            // The material's own reorder level wins over threshold × multiplier (SAT-22 formula).
            $base = $material->reorder_level_qty !== null ? (int) $material->reorder_level_qty : $threshold * max(1, $this->settings->reorder_multiplier);
            $leadUse = $this->leadTimeUse($issued[$id] ?? 0, $supplier['lead_days'] ?? 0);
            $shortage = $base + $leadUse + $short - ($available + $open);

            if ($shortage <= 0 || ($short === 0 && $available > $threshold)) {
                continue;
            }

            if ($supplier === null) {
                $unsupplied[] = ['material_id' => $id, 'code' => (string) $material->code_key, 'name' => (string) $material->name, 'unit' => (string) $material->unit, 'shortage' => $shortage];

                continue;
            }

            $quantity = $this->roundedUp(max($shortage, $supplier['min_order_qty']), $supplier['pack_qty']);
            $groups[$supplier['supplier_id']]['supplier'] = $supplier['name'];
            $groups[$supplier['supplier_id']]['items'][] = ['material_id' => $id, 'code' => (string) $material->code_key, 'name' => (string) $material->name, 'unit' => (string) $material->unit, 'available' => $available, 'on_order' => $open, 'quantity' => $quantity,
                // What the figure is made of, so the buyer sees why this much is proposed.
                'base' => $base, 'lead_use' => $leadUse, 'backorder' => $short, 'lead_days' => $supplier['lead_days'], 'shortage' => $shortage, 'rounded' => $quantity > $shortage,
                'estimate_minor' => $this->lineEstimate($quantity, $supplier), 'currency_code' => $supplier['currency_code']];
        }

        $result = [];

        foreach ($groups as $supplierId => $group) {
            $items = $group['items'];
            // Materials customers already wait for come first.
            usort($items, static fn (array $one, array $other): int => [$other['backorder'] > 0, $one['code']] <=> [$one['backorder'] > 0, $other['code']]);
            $result[] = ['supplier_id' => $supplierId, 'supplier' => $group['supplier'], 'items' => $items];
        }

        return ['groups' => $result, 'unsupplied' => $unsupplied];
    }

    /**
     * The line at the supplier's offered price, in the offer's currency, rounded half up.
     *
     * @param  array{unit_price_minor: int, price_unit_qty: int}  $supplier
     */
    private function lineEstimate(int $quantity, array $supplier): int
    {
        return intdiv($quantity * $supplier['unit_price_minor'] * 2 + $supplier['price_unit_qty'], 2 * $supplier['price_unit_qty']);
    }

    /**
     * Rounds up to whole packs: the supplier's pack multiple, else the minimum order (SAT-23, SAT-04).
     */
    private function roundedUp(int $quantity, int $pack): int
    {
        return $pack > 0 ? intdiv($quantity + $pack - 1, $pack) * $pack : $quantity;
    }

    /**
     * Every active supplier's offer for the given materials, in one query, preferred first.
     *
     * @param  list<int>  $materialIds
     * @return Collection<int, Collection<int, stdClass>>
     */
    private function offers(array $materialIds): Collection
    {
        return DB::table('supplier_materials as sm')->join('suppliers as s', 's.id', '=', 'sm.supplier_id')->whereIn('sm.material_id', $materialIds)->where('s.is_active', true)
            ->orderByDesc('sm.is_preferred')->orderBy('sm.id')
            ->get(['sm.material_id', 'sm.supplier_id', 's.name', 'sm.min_order_qty', 'sm.is_preferred', 'sm.unit_price_minor', 'sm.price_unit_qty', 'sm.currency_code', 'sm.pack_qty', DB::raw('coalesce(sm.lead_days, s.default_lead_days, 0) as lead_days')])
            ->groupBy('material_id');
    }

    /**
     * @param  Collection<int, stdClass>  $candidates
     * @return array{supplier_id: int, name: string, min_order_qty: int, pack_qty: int, lead_days: int, unit_price_minor: int, price_unit_qty: int, currency_code: string}|null
     */
    private function preferredSupplier(Collection $candidates): ?array
    {
        $row = $candidates->first(static fn (object $candidate): bool => (bool) $candidate->is_preferred) ?? $this->cheapest($candidates);

        if ($row === null) {
            return null;
        }

        return ['supplier_id' => (int) $row->supplier_id, 'name' => (string) $row->name, 'min_order_qty' => (int) ($row->min_order_qty ?? 0), 'pack_qty' => (int) ($row->pack_qty ?? $row->min_order_qty ?? 0), 'lead_days' => (int) $row->lead_days,
            'unit_price_minor' => (int) $row->unit_price_minor, 'price_unit_qty' => max(1, (int) $row->price_unit_qty), 'currency_code' => (string) $row->currency_code];
    }

    /**
     * The cheapest offer per unit of the material in the base currency, so a lira price and a dollar price are compared like with like.
     * An offer whose currency has no usable rate is left out of the comparison.
     *
     * @param  Collection<int, stdClass>  $candidates
     */
    private function cheapest(Collection $candidates): ?stdClass
    {
        $best = null;
        $bestCost = null;

        foreach ($candidates as $candidate) {
            try {
                $rate = $this->rates->for((string) $candidate->currency_code);
            } catch (PurchasingException) {
                continue;
            }

            $cost = bcdiv(bcmul((string) (int) $candidate->unit_price_minor, (string) $rate['numerator']), bcmul((string) $rate['denominator'], (string) max(1, (int) $candidate->price_unit_qty)), self::COST_SCALE);

            if ($bestCost === null || bccomp($cost, $bestCost, self::COST_SCALE) < 0) {
                $best = $candidate;
                $bestCost = $cost;
            }
        }

        return $best;
    }

    /**
     * Quantity customers already ordered without stock behind it (STK-34): demand that no reservation reflects yet.
     *
     * @param  list<int>  $materialIds
     * @return array<int, int>
     */
    private function backordered(array $materialIds): array
    {
        return $this->sumsByMaterial(DB::table('material_shortages')->whereIn('material_id', $materialIds)->where('status', 'open')->groupBy('material_id')->selectRaw('material_id, sum(quantity) as total'));
    }

    /**
     * @param  list<int>  $materialIds
     * @return array<int, int>
     */
    private function onOrder(array $materialIds): array
    {
        return $this->sumsByMaterial(DB::table('purchase_order_items as i')->join('purchase_orders as p', 'p.id', '=', 'i.purchase_order_id')->whereIn('i.material_id', $materialIds)->whereIn('p.status', [PurchaseOrderStatus::Sent->value, PurchaseOrderStatus::PartiallyReceived->value])
            ->groupBy('i.material_id')->selectRaw('i.material_id as material_id, sum(i.ordered_qty - i.received_qty - i.cancelled_qty) as total'));
    }

    /**
     * Quantity issued to production inside the consumption window, per material.
     *
     * @param  list<int>  $materialIds
     * @return array<int, int>
     */
    private function issued(array $materialIds): array
    {
        $window = max(1, $this->settings->consumption_window_days);

        return array_map(static fn (int $delta): int => $delta * -1, $this->sumsByMaterial(DB::table('inventory_movements')->whereIn('material_id', $materialIds)->where('reason', 'production_issue')->where('occurred_at', '>=', now()->subDays($window))
            ->groupBy('material_id')->selectRaw('material_id, sum(delta_on_hand) as total')));
    }

    /**
     * @return array<int, int>
     */
    private function sumsByMaterial(Builder $query): array
    {
        $sums = [];

        foreach ($query->get() as $row) {
            $sums[(int) $row->material_id] = (int) $row->total;
        }

        return $sums;
    }

    private function leadTimeUse(int $issued, int $leadDays): int
    {
        $window = max(1, $this->settings->consumption_window_days);

        return intdiv($issued * $leadDays * 2 + $window, 2 * $window);
    }
}
