<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Data\Documents\ProductionSheetVersion;
use App\Models\Order;
use App\Models\Shipment;
use App\Services\Localization\ShopClock;
use App\Services\Localization\SizeFormatter;
use App\Services\Orders\LineOptions;
use App\Services\Shipping\CarrierNames;
use App\Settings\DocumentSettings;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Order documents as PDF in five languages. Two audiences, two sheets (ROL-02, ROL-03):
 * the customer order summary (prices and customer data) and the workshop production sheet (neither).
 * The workshop sheet is built from a data set that never contains an amount or a person, so a template mistake cannot leak them.
 */
final readonly class DocumentRenderer
{
    private const string PAPER_SHEET = 'a4';

    private const string PAPER_LABEL = 'a6';

    private const string PAPER_SINGLE_BARCODE = 'a7';

    private const string ORIENTATION_LANDSCAPE = 'landscape';

    private const int LABELS_PER_ROW = 2;

    private const string ORDER_SUMMARY = 'order_summary';

    public function __construct(
        private DocumentSettings $documents,
        private Code128 $barcodes,
        private RecipientAddress $recipients,
        private Qr $qr,
        private DocumentLinks $links,
        private DocumentIdentity $identity,
        private DocumentLocale $locales,
        private OrderSummaryData $summaries,
        private ProductionSheetData $sheets,
        private ShipmentBlock $shipments,
        private LineOptions $options,
        private SizeFormatter $sizes,
        private ShopClock $clock,
        private PdfFactory $pdf,
        private DocumentLanguage $language,
        private CarrierNames $carriers,
    ) {}

    public function orderSummaryHtml(Order $order, ?string $locale = null): string
    {
        $locale ??= $this->locales->forOrder($order);

        return $this->language->render('order_summary', $locale, fn (): string => view('pdf.order-summary', [
            'locale' => $locale,
            'identity' => $this->identity->for($locale),
            'qr' => $this->qr->dataUri($this->links->customerLink($order, self::ORDER_SUMMARY)),
        ] + $this->summaries->for($order, $locale))->render());
    }

    /**
     * Four versions (DOK-22): prices shown or not × customer shown or not. The default is the anonymous, priceless sheet
     * the workshop gets (DOK-23); the caller decides who may ask for the others (DOK-24).
     */
    public function productionSheetHtml(Order $order, bool $withPrices = false, bool $withCustomer = false, ?int $productionJobId = null): string
    {
        $locale = $this->documents->internal_locale;

        return $this->language->render('production_sheet', $locale, fn (): string => view('pdf.production-sheet', [
            'locale' => $locale,
            'identity' => $this->identity->for($locale),
            'number' => $order->order_number,
            'qr' => $this->qr->dataUri($this->links->staffLink($order)),
        ] + $this->sheets->for($order, new ProductionSheetVersion($withPrices, $withCustomer), $locale, $productionJobId))->render());
    }

    public function orderSummaryPdf(Order $order, ?string $locale = null): string
    {
        $locale ??= $this->locales->forOrder($order);

        return $this->pdf->render($this->orderSummaryHtml($order, $locale), pageNumberLocale: $locale);
    }

    public function productionSheetPdf(Order $order, bool $withPrices = false, bool $withCustomer = false, ?int $productionJobId = null): string
    {
        return $this->pdf->render($this->productionSheetHtml($order, $withPrices, $withCustomer, $productionJobId), pageNumberLocale: $this->documents->internal_locale);
    }

    /**
     * Picking list (DOK-12, DOK-23): what to take for an order, in the team language, with neither prices nor people.
     * The barcode carries the order public_id (DOK-41).
     */
    public function pickingListHtml(Order $order): string
    {
        $locale = $this->documents->internal_locale;
        /** @var array<int, list<array{code: string, name: string, unit: string, quantity: int}>> $materials */
        $materials = [];

        foreach (DB::table('inventory_reservations as r')->join('inventory_levels as l', 'l.id', '=', 'r.inventory_level_id')->join('materials as m', 'm.id', '=', 'l.material_id')
            ->where('r.order_id', $order->id)->whereNull('r.closed_at')->orderBy('m.code_key')
            ->get(['r.order_item_id', 'm.code_key', 'm.name', 'm.unit', 'r.quantity', 'r.consumed_qty', 'r.released_qty']) as $row) {
            $materials[(int) $row->order_item_id][] = [
                'code' => (string) $row->code_key, 'name' => (string) $row->name, 'unit' => (string) $row->unit,
                'quantity' => (int) $row->quantity - (int) $row->consumed_qty - (int) $row->released_qty,
            ];
        }

        return $this->language->render('picking_list', $locale, fn (): string => view('pdf.picking-list', [
            'locale' => $locale,
            'identity' => $this->identity->for($locale),
            'number' => $order->order_number,
            'barcode' => $this->barcodes->dataUri($order->public_id),
            'qr' => $this->qr->dataUri($this->links->staffLink($order)),
            'items' => DB::table('order_items')->where('order_id', $order->id)->orderBy('line_no')->get()->map(fn (stdClass $item): array => [
                'line_no' => (int) $item->line_no,
                'name' => (string) $item->product_title_snapshot,
                'options' => $this->options->labels($item),
                'sku' => $item->sku_snapshot,
                'size' => $item->width_mm === null ? null : $this->sizes->millimetreSize((int) $item->width_mm, (int) $item->height_mm, $locale),
                'quantity' => (int) $item->quantity,
                'materials' => $materials[(int) $item->id] ?? [],
            ])->all(),
        ])->render());
    }

    /**
     * Shipping label (DOK-12, DOK-41): in the team language, tracking number as CODE128. The default is anonymous; the
     * recipient's name, address and phone are added only when the caller has checked the personal data permission (DOK-24).
     */
    public function shippingLabelHtml(Shipment $shipment, bool $withRecipient = false): string
    {
        $locale = $this->documents->internal_locale;
        $order = Order::query()->findOrFail($shipment->order_id);
        $recipient = $withRecipient ? $this->recipients->for($order->id, $locale) : null;

        return $this->language->render('shipping_label', $locale, fn (): string => view('pdf.shipping-label', [
            'locale' => $locale,
            'identity' => $this->identity->for($locale),
            'number' => $order->order_number,
            'carrier' => $this->carriers->of($shipment->carrier_code),
            'sender' => $this->identity->sender(),
            'tracking' => $shipment->tracking_number,
            'shipment' => $shipment->public_id,
            'barcode' => $this->barcodes->dataUri($shipment->tracking_number ?? $shipment->public_id),
            'anonymous' => ! $withRecipient,
            'recipient' => $recipient['name'] ?? '',
            'address' => $recipient['lines'] ?? [],
            'phone' => $recipient['phone'] ?? null,
            'weight' => $this->shipments->weight($shipment->weight_g, $locale),
        ])->render());
    }

    /**
     * Several sheets of one kind as a single document: the head of the first, then every body starting on a new page.
     *
     * @param  list<string>  $pages  complete HTML documents from the same template, at least one
     */
    public function combinedPdf(array $pages): string
    {
        $bodies = array_map(static fn (string $html): string => preg_match('#<body>(.*)</body>#s', $html, $body) === 1 ? $body[1] : '', $pages);
        $head = strstr($pages[0] ?? '', '<body>', true);
        $html = $head.'<body>'.implode('<div style="page-break-after: always"></div>', $bodies).'</body></html>';

        return $this->pdf->render($html, pageNumberLocale: $this->documents->internal_locale);
    }

    public function pickingListPdf(Order $order): string
    {
        return $this->pdf->render($this->pickingListHtml($order), pageNumberLocale: $this->documents->internal_locale);
    }

    public function shippingLabelPdf(Shipment $shipment, bool $withRecipient = false): string
    {
        return $this->pdf->render($this->shippingLabelHtml($shipment, $withRecipient), self::PAPER_LABEL);
    }

    /**
     * Delivery note of one shipment (DOK-10, DOK-27, TCB-21): a customer document in the order language listing what was
     * shipped, never a price and never titled as an invoice. The recipient's name and address are added only when the
     * caller has checked the personal data permission (DOK-23, DOK-24).
     */
    public function deliveryNoteHtml(Shipment $shipment, bool $withRecipient = false): string
    {
        $order = Order::query()->findOrFail($shipment->order_id);
        $locale = $this->locales->forOrder($order);

        return $this->language->render('delivery_note', $locale, fn (): string => view('pdf.delivery-note', [
            'locale' => $locale,
            'identity' => $this->identity->for($locale),
            'parcels' => $this->shipments->for($order->id, $locale)['parcels'] ?? 1,
            'number' => $order->order_number,
            'shipment' => $shipment->public_id,
            'carrier' => $this->carriers->of($shipment->carrier_code),
            'tracking' => $shipment->tracking_number,
            'date' => $this->clock->longDate($shipment->shipped_at ?? $shipment->created_at, $locale),
            'recipient' => $withRecipient ? $this->recipients->for($order->id, $locale) : null,
            'items' => DB::table('shipment_items as s')->join('order_items as i', 'i.id', '=', 's.order_item_id')
                ->where('s.shipment_id', $shipment->id)->orderBy('i.line_no')
                ->get(['i.product_title_snapshot', 'i.variant_title_snapshot', 'i.options_snapshot', 'i.sku_snapshot', 'i.width_mm', 'i.height_mm', 's.quantity'])
                ->map(fn (stdClass $item): array => [
                    'name' => (string) $item->product_title_snapshot,
                    'options' => $this->options->labels($item),
                    'sku' => (string) $item->sku_snapshot,
                    'size' => $item->width_mm === null ? null : $this->sizes->documentSize((int) $item->width_mm, (int) $item->height_mm, $locale),
                    'quantity' => (int) $item->quantity,
                ])->all(),
        ])->render());
    }

    public function deliveryNotePdf(Shipment $shipment, bool $withRecipient = false): string
    {
        return $this->pdf->render($this->deliveryNoteHtml($shipment, $withRecipient), self::PAPER_SHEET, pageNumberLocale: $this->locales->forOrder(Order::query()->findOrFail($shipment->order_id)));
    }

    /**
     * Barcode labels in the team language (DOK-12, DOK-40, DOK-41): the SKU as CODE128 with its readable text, the product
     * name and size. One label prints on a small landscape page, several on an A4 sheet.
     *
     * @param  non-empty-list<BarcodeLabel>  $labels
     */
    public function barcodeLabelsHtml(array $labels): string
    {
        $locale = $this->documents->internal_locale;

        return $this->language->render('barcode_labels', $locale, fn (): string => view('pdf.barcode-labels', [
            'locale' => $locale,
            'identity' => $this->identity->for($locale),
            'single' => count($labels) === 1,
            'columns' => count($labels) === 1 ? 1 : self::LABELS_PER_ROW,
            'labels' => array_map(fn (BarcodeLabel $label): array => [
                'sku' => $label->sku,
                'name' => $label->name,
                'size' => $label->size,
                'quantity' => $label->quantity,
                'barcode' => $this->barcodes->dataUri($label->sku),
            ], $labels),
        ])->render());
    }

    /**
     * @param  non-empty-list<BarcodeLabel>  $labels
     */
    public function barcodeLabelsPdf(array $labels): string
    {
        return count($labels) === 1
            ? $this->pdf->render($this->barcodeLabelsHtml($labels), self::PAPER_SINGLE_BARCODE, self::ORIENTATION_LANDSCAPE)
            : $this->pdf->render($this->barcodeLabelsHtml($labels), self::PAPER_SHEET);
    }
}
