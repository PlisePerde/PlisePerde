<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Enums\StockAlertLevel;
use App\Services\Audit\AuditLogger;
use App\Services\Purchasing\SuggestionNotifier;
use App\Settings\AutomationSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Keeps one open low-stock alert per material (SIP-14). A material is low when its available stock (on hand minus
 * reserved) is at or below its own threshold, or the shared threshold when it has none; critical when at or below the
 * critical threshold, which falls back to a percentage of the low one. The alert resolves when stock recovers. New and
 * escalated alerts need the switch `automations.low_stock_enabled` (STK-37); open ones still resolve while it is off.
 */
final readonly class StockAlertService
{
    public function __construct(private AutomationSettings $settings, private StockThresholds $thresholds, private LowStockNotifier $notifier, private AuditLogger $audit) {}

    /**
     * @return array{opened: int, escalated: int, resolved: int}
     */
    public function evaluate(): array
    {
        $result = ['opened' => 0, 'escalated' => 0, 'resolved' => 0];

        $openAlerts = DB::table('stock_alerts')->whereNotNull('active_key')->get()->keyBy('material_id');
        $watched = [];

        foreach (DB::table('materials as m')->join('inventory_levels as l', 'l.material_id', '=', 'm.id')->where('m.is_active', true)->get(['m.id', 'm.code_key', 'm.low_stock_threshold_qty', 'm.critical_stock_threshold_qty', 'l.on_hand_qty', 'l.reserved_qty']) as $row) {
            $low = $this->thresholds->low($row->low_stock_threshold_qty === null ? null : (int) $row->low_stock_threshold_qty);

            if ($low === null) {
                continue;
            }

            $watched[(int) $row->id] = true;
            $critical = $this->thresholds->critical($row->critical_stock_threshold_qty === null ? null : (int) $row->critical_stock_threshold_qty, $low);
            $available = (int) $row->on_hand_qty - (int) $row->reserved_qty;
            $level = $available <= $critical ? 'critical' : ($available <= $low ? 'low' : null);
            $open = $openAlerts->get($row->id);

            if ($level === null) {
                if ($open !== null) {
                    DB::table('stock_alerts')->where('id', $open->id)->update(['status' => 'resolved', 'active_key' => null, 'resolved_at' => now()]);
                    $result['resolved']++;
                }

                continue;
            }

            if ($this->settings->low_stock_enabled !== true) {
                continue;
            }

            if ($open === null) {
                $alertId = DB::table('stock_alerts')->insertGetId([
                    'material_id' => $row->id, 'level' => $level, 'on_hand_qty_at_open' => (int) $row->on_hand_qty, 'available_qty_at_open' => $available,
                    'status' => 'open', 'active_key' => 'stock_alert:'.$row->id, 'opened_at' => now(),
                ]);
                $result['opened']++;
                $this->notifier->notify($alertId, (string) $row->code_key, StockAlertLevel::from($level));
            } elseif ($open->level === 'low' && $level === 'critical') {
                DB::table('stock_alerts')->where('id', $open->id)->update(['level' => 'critical', 'status' => 'open', 'seen_at' => null, 'seen_by_user_id' => null]);
                $result['escalated']++;
                $this->notifier->notify((int) $open->id, (string) $row->code_key, StockAlertLevel::Critical);
            }
        }

        $result['resolved'] += $this->closeUnwatched($openAlerts, $watched);

        if ($result['opened'] > 0) {
            app(SuggestionNotifier::class)->notify();
        }

        return $result;
    }

    /**
     * An alert of a material that is switched off or has no threshold any more would otherwise stay open for ever.
     *
     * @param  Collection<array-key, stdClass>  $openAlerts  keyed by material id
     * @param  array<int, true>  $watched  materials this run still follows
     */
    private function closeUnwatched(Collection $openAlerts, array $watched): int
    {
        $closed = 0;

        foreach ($openAlerts as $materialId => $alert) {
            if (isset($watched[(int) $materialId])) {
                continue;
            }

            DB::table('stock_alerts')->where('id', $alert->id)->update(['status' => 'resolved', 'active_key' => null, 'resolved_at' => now()]);
            $active = (bool) DB::table('materials')->where('id', $materialId)->value('is_active');
            $this->audit->record('inventory', 'stock_alert_closed', 'Stock alert closed', ['material_id' => (int) $materialId, 'reason' => $active ? 'no_threshold' : 'material_inactive']);
            $closed++;
        }

        return $closed;
    }
}
