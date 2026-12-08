<?php

declare(strict_types=1);

namespace App\Services\Warranty;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * The warranty register: one row per delivered line and part with fixed start and end dates (SCU-08). Warranty runs from the
 * delivery day on the shop's calendar (IAD-62) with the months copied at sale time (IAD-63). A replaced part does not start a
 * new warranty (IAD-68): the lines of an exchange order and of a warranty part order take the dates of the line they replace.
 */
final readonly class WarrantyRegistry
{
    public function __construct(private GeneralSettings $general) {}

    /**
     * The delivery moment: the status history when the order reached "delivered", otherwise the last delivered parcel.
     */
    public function deliveredAt(Order $order): ?CarbonImmutable
    {
        $moment = DB::table('order_status_history')->where('order_id', $order->id)->where('to_status', OrderStatus::Delivered->value)->orderByDesc('id')->value('occurred_at')
            ?? DB::table('shipments')->where('order_id', $order->id)->whereNotNull('delivered_at')->max('delivered_at');

        return $moment === null ? null : CarbonImmutable::parse((string) $moment, 'UTC');
    }

    /**
     * Whether any line of the order carries a warranty term: without one there is nothing to certify, and the certificate must not
     * be offered (TD-033, TD-057).
     */
    public function hasTerms(Order $order): bool
    {
        foreach (DB::table('order_items')->where('order_id', $order->id)->pluck('warranty_snapshot') as $snapshot) {
            $terms = json_decode((string) $snapshot, true);

            if (is_array($terms) && $terms !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * Writes the missing registrations of a delivered order; calling it again changes nothing. A delivery that was taken back
     * and made again on another day moves rows that carry no hand-set end date.
     *
     * @return bool whether the order is delivered
     */
    public function register(Order $order): bool
    {
        $deliveredAt = $this->deliveredAt($order);

        if (! $deliveredAt instanceof CarbonImmutable) {
            return false;
        }

        $start = $deliveredAt->setTimezone($this->general->timezone)->toDateString();

        DB::transaction(function () use ($order, $start): void {
            foreach (DB::table('order_items')->where('order_id', $order->id)->orderBy('line_no')->get(['id', 'product_id', 'warranty_snapshot']) as $item) {
                foreach ((array) json_decode((string) $item->warranty_snapshot, true) as $term) {
                    $this->write($order, $item, (string) $term['component'], (int) $term['months'], $start);
                }
            }
        });

        return true;
    }

    /**
     * The registration a line's part is covered by, or null when none was registered (service requests link to it).
     */
    public function registrationId(int $orderItemId, string $component): ?int
    {
        $id = DB::table('warranty_registrations')->where('order_item_id', $orderItemId)->where('component_key', $component)->value('id');

        return $id === null ? null : (int) $id;
    }

    /**
     * The end day that counts for one line and part: the hand-set one when staff gave one (IAD-68), else the registered one.
     */
    public function endDate(int $orderItemId, string $component): ?CarbonImmutable
    {
        $row = DB::table('warranty_registrations')->where('order_item_id', $orderItemId)->where('component_key', $component)->first(['end_date', 'override_end_date']);

        return $row === null ? null : CarbonImmutable::parse((string) ($row->override_end_date ?? $row->end_date), $this->general->timezone)->endOfDay();
    }

    private function write(Order $order, stdClass $item, string $component, int $months, string $start): void
    {
        $existing = DB::table('warranty_registrations')->where('order_item_id', $item->id)->where('component_key', $component)->first(['id', 'start_date', 'override_end_date']);

        if ($existing !== null && (substr((string) $existing->start_date, 0, 10) === $start || $existing->override_end_date !== null)) {
            return;
        }

        $replaced = $this->replacedRegistration($order, (int) $item->product_id, $component);
        $startDate = $replaced instanceof stdClass ? substr((string) $replaced->start_date, 0, 10) : $start;
        $endDate = $replaced instanceof stdClass
            ? substr((string) ($replaced->override_end_date ?? $replaced->end_date), 0, 10)
            : CarbonImmutable::parse($start)->addMonthsNoOverflow($months)->toDateString();

        DB::table('warranty_registrations')->updateOrInsert(
            ['order_item_id' => $item->id, 'component_key' => $component],
            ['order_id' => $order->id, 'warranty_months' => $months, 'start_date' => $startDate, 'end_date' => $endDate, 'created_at' => now()],
        );
    }

    /**
     * The registration of the line this one replaces: an exchange takes it from the original order, a warranty part order from
     * the line of the service request it was sent for; null for a normal sale.
     */
    private function replacedRegistration(Order $order, int $productId, string $component): ?stdClass
    {
        $query = DB::table('warranty_registrations as w')->join('order_items as i', 'i.id', '=', 'w.order_item_id')
            ->where('w.component_key', $component);

        $original = DB::table('orders')->where('id', $order->id)->value('exchange_of_order_id');

        if ($original !== null) {
            return (clone $query)->where('w.order_id', $original)->where('i.product_id', $productId)->orderBy('w.id')->first(['w.start_date', 'w.end_date', 'w.override_end_date']);
        }

        $requested = DB::table('service_requests')->where('part_order_id', $order->id)->where('warranty_result', 'in_warranty')->value('order_item_id');

        return $requested === null ? null : (clone $query)->where('w.order_item_id', $requested)->first(['w.start_date', 'w.end_date', 'w.override_end_date']);
    }
}
