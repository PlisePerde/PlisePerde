<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Settings\InventorySettings;
use Illuminate\Support\Facades\DB;

/**
 * How many days a short material takes to arrive (Q-60): the preferred supplier's lead days, else the fastest supplier that states
 * one, else the supplier's default lead days, else the configured fallback. The order is taken and this time is added to delivery.
 */
final readonly class SupplyLeadTime
{
    public function __construct(private InventorySettings $settings) {}

    public function daysFor(int $materialId): int
    {
        $rows = DB::table('supplier_materials as sm')->join('suppliers as s', 's.id', '=', 'sm.supplier_id')
            ->where('sm.material_id', $materialId)->where('s.is_active', true)
            ->orderByDesc('sm.is_preferred')
            ->get(['sm.lead_days', 'sm.is_preferred', 's.default_lead_days']);

        $stated = static fn (\stdClass $row): ?int => $row->lead_days ?? $row->default_lead_days;
        $preferred = $rows->first(fn (\stdClass $row): bool => (bool) $row->is_preferred && $stated($row) !== null);

        if ($preferred !== null) {
            return (int) $stated($preferred);
        }

        $days = $rows->map($stated)->filter(static fn (?int $value): bool => $value !== null)->min();

        return $days === null ? $this->settings->backorder_fallback_lead_days : (int) $days;
    }

    /**
     * The longest lead time among materials a configuration is short of; zero when stock covers everything.
     *
     * @param  array<int, int>  $needs  material_id => quantity
     */
    public function daysForShortfall(array $needs): int
    {
        $longest = 0;

        foreach ($needs as $materialId => $quantity) {
            $available = (int) DB::table('inventory_levels')->where('material_id', $materialId)->selectRaw('on_hand_qty - reserved_qty as free')->value('free');

            if ($available < $quantity) {
                $longest = max($longest, $this->daysFor($materialId));
            }
        }

        return $longest;
    }
}
