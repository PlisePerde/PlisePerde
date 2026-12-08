<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Enums\PublicationStatus;
use App\Enums\ShipmentStatus;
use App\Models\Option;
use App\Models\Order;
use App\Models\ShippingCarrier;
use App\Services\Localization\Locales;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\CustomerPanelPaths;
use App\Services\Shipping\TrackingLink;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * What the single order page shows besides the payment block, chosen by the order's state (T-2.10.05, ADR-0024): the status timeline,
 * package-by-package tracking, the delivered-order links and "order again" links for a cancelled order. Every value comes from the
 * order's own rows; nothing is typed into the page.
 */
final readonly class OrderPageDetails
{
    private const array SENT_SHIPMENTS = [ShipmentStatus::HandedOver, ShipmentStatus::InTransit, ShipmentStatus::OutForDelivery, ShipmentStatus::Delivered];

    public function __construct(private OrderLinks $links, private ContentUrl $urls, private GeneralSettings $general) {}

    /**
     * Status changes in the order they happened, in the shop's time zone. An order with nothing to pay (a sample) is created in
     * "waiting for payment" only as a bookkeeping step; the customer never waited for a payment, so that row is not shown (T5-v2-003).
     *
     * @return list<array{at: string, label: string}>
     */
    public function timeline(Order $order): array
    {
        $steps = [];

        foreach (DB::table('order_status_history')->where('order_id', $order->id)->orderBy('occurred_at')->orderBy('id')->get() as $row) {
            if ($order->total_minor === 0 && $row->to_status === OrderStatus::PendingPayment->value) {
                continue;
            }

            $steps[] = [
                'at' => CarbonImmutable::parse((string) $row->occurred_at, 'UTC')->setTimezone($this->general->timezone)->isoFormat('LLL'),
                'label' => (string) __('order_statuses.'.$row->to_status),
            ];
        }

        return $steps;
    }

    /**
     * The derived "partially shipped" view state (glossary "kısmen gönderildi", never an `orders.status` value): some ordered
     * pieces left in a shipment and others have not yet.
     */
    public function partiallyShipped(Order $order): bool
    {
        // Only an order still on its way can be partly sent: not one waiting for payment, cancelled or already received.
        if (in_array($order->status, [OrderStatus::PendingPayment, OrderStatus::Cancelled], true) || in_array($order->status->value, OrderStatus::receivedValues(), true)) {
            return false;
        }

        $sent = (int) DB::table('shipment_items as i')->join('shipments as s', 's.id', '=', 'i.shipment_id')
            ->where('s.order_id', $order->id)->whereIn('s.status', array_map(static fn (ShipmentStatus $status): string => $status->value, self::SENT_SHIPMENTS))
            ->sum('i.quantity');

        return $sent > 0 && $sent < (int) DB::table('order_items')->where('order_id', $order->id)->where('item_kind', '<>', 'service')->sum('quantity');
    }

    /**
     * One entry per parcel: carrier, tracking, the lines inside and when its state last changed.
     *
     * @return list<array{carrier: string, number: string|null, status: string, url: string|null, items: list<string>, updated: string|null}>
     */
    public function shipments(Order $order): array
    {
        $rows = DB::table('shipments')->where('order_id', $order->id)->orderBy('id')->get();
        $carriers = ShippingCarrier::query()->whereIn('code_key', $rows->pluck('carrier_code')->filter()->unique()->all())->get()->keyBy('code_key');
        $contents = DB::table('shipment_items')->join('order_items', 'order_items.id', '=', 'shipment_items.order_item_id')
            ->whereIn('shipment_items.shipment_id', $rows->pluck('id')->all())->orderBy('order_items.line_no')
            ->get(['shipment_items.shipment_id', 'shipment_items.quantity', 'order_items.product_title_snapshot'])->groupBy('shipment_id');
        $shipments = [];

        foreach ($rows as $row) {
            $carrier = $carriers->get((string) $row->carrier_code);
            $template = $carrier instanceof ShippingCarrier ? $carrier->tracking_url_template : null;
            $number = $row->tracking_number === null ? null : (string) $row->tracking_number;

            $shipments[] = [
                'carrier' => $carrier instanceof ShippingCarrier ? $carrier->name : (string) $row->carrier_code,
                'number' => $number,
                'status' => (string) __('store.order_page.shipment.'.$row->status),
                'url' => TrackingLink::for(is_string($template) ? $template : null, $number),
                'items' => array_values(array_map(static fn (\stdClass $line): string => $line->product_title_snapshot.' × '.(int) $line->quantity, ($contents->get($row->id) ?? collect())->all())),
                'updated' => $this->lastMovement($row),
            ];
        }

        return $shipments;
    }

    /**
     * Review and invoice after delivery: the review link is the signed one (guests too); the legal invoice lives in the member's
     * account, so only the owner gets that link. The warranty certificate is downloaded on the page itself (OrderDocumentsPanel).
     *
     * @return list<array{key: string, url: string}>
     */
    public function deliveredLinks(Order $order, bool $owner): array
    {
        if (! in_array($order->status->value, OrderStatus::receivedValues(), true)) {
            return [];
        }

        $links = [['key' => 'review', 'url' => $this->links->signedPage($order, 'review.form')]];

        if ($owner) {
            $links[] = ['key' => 'invoice', 'url' => url(app(CustomerPanelPaths::class)->invoices())];
            // A return of a delivered order is opened from the member's returns page (page-map.md §4).
            $links[] = ['key' => 'return', 'url' => url(app(CustomerPanelPaths::class)->returns())];
        }

        return $links;
    }

    /**
     * "Order again" for a cancelled, delivered or completed order (SPR-29, ADR-0146): each made-to-measure or ready line opens its
     * product with the same size, quantity and the recorded choices, where the wizard checks them again against today's catalog,
     * price and stock. A product that is not sold any more is listed with that reason and no link.
     *
     * @return list<array{name: string, url: string|null}>
     */
    public function reorderLinks(Order $order): array
    {
        if ($order->status !== OrderStatus::Cancelled && ! in_array($order->status->value, OrderStatus::receivedValues(), true)) {
            return [];
        }

        $locale = app()->getLocale();
        $names = config()->array('wizard.query')[$locale] ?? config()->array('wizard.query')[app(Locales::class)->default()->code];
        $links = [];

        foreach (DB::table('order_items')->where('order_id', $order->id)->where('item_kind', '<>', 'service')->orderBy('line_no')->get() as $item) {
            $slug = DB::table('slugs')->where('product_id', $item->product_id)->where('locale', $locale)->value('slug');
            $published = DB::table('products')->where('id', $item->product_id)->where('status', PublicationStatus::Published->value)->exists();

            if (! is_string($slug) || ! $published) {
                $links[] = ['name' => (string) $item->product_title_snapshot, 'url' => null];

                continue;
            }

            $query = array_filter([
                // The address carries millimetres (SHB-21).
                $names['width'] => $item->width_mm === null ? null : (int) $item->width_mm,
                $names['height'] => $item->height_mm === null ? null : (int) $item->height_mm,
                $names['quantity'] => (int) $item->quantity > 1 ? (int) $item->quantity : null,
            ], static fn (mixed $value): bool => $value !== null);

            foreach ($this->choices($item) as $group => $value) {
                $query[$names['choices'].'['.$group.']'] = $value;
            }

            $links[] = ['name' => (string) $item->product_title_snapshot, 'url' => $this->urls->path($slug, $locale).($query === [] ? '' : '?'.http_build_query($query))];
        }

        return $links;
    }

    private function lastMovement(\stdClass $shipment): ?string
    {
        $moment = $shipment->tracking_event_at ?? $shipment->delivered_at ?? $shipment->shipped_at ?? null;

        return $moment === null ? null : CarbonImmutable::parse((string) $moment, 'UTC')->setTimezone($this->general->timezone)->settings(['locale' => app()->getLocale()])->isoFormat('LLL');
    }

    /**
     * The recorded choices as group code => value key: the variant's fabric plus the priced options of the snapshot.
     *
     * @return array<string, string>
     */
    private function choices(\stdClass $item): array
    {
        $ids = array_column((array) json_decode((string) ($item->options_snapshot ?? '[]'), true), 'option_id');
        $fabricId = DB::table('product_variants')->where('id', $item->variant_id ?? 0)->value('fabric_option_id');

        if (is_numeric($fabricId)) {
            $ids[] = (int) $fabricId;
        }

        $choices = [];

        foreach (Option::query()->with('group')->whereIn('id', $ids)->get() as $option) {
            if ($option->group !== null) {
                $choices[$option->group->code_key] = $option->value_key;
            }
        }

        return $choices;
    }
}
