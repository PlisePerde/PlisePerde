<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Contracts\AdminLinks;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Enums\ProductType;
use App\Models\Order;
use App\Services\Audit\AuditLogger;
use App\Services\Inventory\SupplyLeadTime;
use App\Services\Legal\LateDelivery;
use App\Services\Localization\ShopClock;
use App\Services\Notifications\StaffAlerts;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The delivery day shown before payment is an estimate; the day on the order becomes final when the payment is confirmed
 * (delivery policy §1). A payment confirmed on a later day is estimated again from that day. The day only ever moves later,
 * the old one goes to `order_delivery_date_changes`, and staff are told to inform the buyer (SPR-32: the message is theirs to
 * send); they are warned louder when the new day lies beyond the longest time to deliver and the buyer never agreed to that.
 */
final readonly class PromisedDateFinalisation
{
    public const string STAFF_PERMISSION = 'change_order_status';

    public function __construct(private DeliveryDateEstimator $estimator, private SupplyLeadTime $leadTime, private ShopClock $clock, private AuditLogger $audit, private StaffAlerts $alerts, private AdminLinks $links, private LateDelivery $lateDelivery) {}

    /**
     * Must run inside the transaction that confirms the payment, before the production jobs of the order are opened.
     */
    public function onPaymentConfirmed(Order $order): void
    {
        $stored = DB::table('orders')->where('id', $order->id)->first(['promised_delivery_date', 'created_at', 'zone_id', 'carrier_code', 'late_delivery_accepted_at']);

        if ($stored === null || $stored->promised_delivery_date === null) {
            return;
        }

        $orderedAt = CarbonImmutable::parse((string) $stored->created_at, 'UTC');
        $timezone = $this->clock->now()->getTimezone();

        if ($orderedAt->setTimezone($timezone)->toDateString() === $this->clock->today()) {
            return;
        }

        $previous = CarbonImmutable::parse((string) $stored->promised_delivery_date)->toDateString();
        $final = $this->estimateFromNow($order->id, (int) $stored->zone_id, $stored->carrier_code === null ? null : (string) $stored->carrier_code);

        if (! $final instanceof CarbonImmutable || $final->toDateString() <= $previous) {
            return;
        }

        DB::table('orders')->where('id', $order->id)->update(['promised_delivery_date' => $final->toDateString(), 'updated_at' => now()]);
        DB::table('order_delivery_date_changes')->insert([
            'order_id' => $order->id, 'previous_date' => $previous, 'new_date' => $final->toDateString(), 'note' => (string) __('consumer_rights_admin.finalised_note', [], 'tr'),
            'notify_customer' => false, 'changed_by_user_id' => null, 'created_at' => now(),
        ]);
        $this->audit->record('orders', 'delivery_date_finalised', 'Delivery date finalised on payment', ['order' => $order->public_id, 'from' => $previous, 'to' => $final->toDateString()], $order);

        $beyond = $stored->late_delivery_accepted_at === null && $this->lateDelivery->exceeds($final, $orderedAt);
        $this->alerts->toHolders(self::STAFF_PERMISSION, new StaffNotice(
            (string) __($beyond ? 'consumer_rights_admin.finalised_beyond_title' : 'consumer_rights_admin.finalised_title', ['number' => (string) $order->order_number, 'date' => $this->clock->displayDate($final, 'tr')], 'tr'),
            $beyond ? StaffNoticeLevel::Danger : StaffNoticeLevel::Warning,
            (string) __($beyond ? 'consumer_rights_admin.finalised_beyond_body' : 'consumer_rights_admin.finalised_body', ['days' => $this->lateDelivery->limitDays()], 'tr'),
            (string) __('consumer_rights_admin.open_orders', [], 'tr'), $this->links->orders(),
        ));
    }

    private function estimateFromNow(int $orderId, int $zoneId, ?string $carrierCode): ?CarbonImmutable
    {
        $load = DB::table('order_items')->where('order_id', $orderId)->where('item_kind', ProductType::MadeToMeasure->value)
            ->selectRaw('coalesce(sum(quantity), 0) as units, coalesce(sum(width_mm * height_mm * quantity), 0) as area_mm2')->first();
        $units = (int) ($load->units ?? 0);

        if ($units === 0) {
            return null;
        }

        $supplyDays = (int) DB::table('material_shortages as s')->join('order_items as i', 'i.id', '=', 's.order_item_id')->where('i.order_id', $orderId)->where('s.status', 'open')
            ->distinct()->pluck('s.material_id')->map(fn (mixed $materialId): int => $this->leadTime->daysFor((int) $materialId))->max();
        $leadDays = (int) DB::table('order_items as i')->join('products as p', 'p.id', '=', 'i.product_id')->where('i.order_id', $orderId)->where('i.item_kind', ProductType::MadeToMeasure->value)->max('p.production_lead_days');
        $range = $this->estimator->forUnits($units, $zoneId, $supplyDays, $this->estimator->transitDays($zoneId, $carrierCode), (int) ($load->area_mm2 ?? 0), $leadDays);

        return $range === null ? null : $range['latest'];
    }
}
