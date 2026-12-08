<?php

declare(strict_types=1);

namespace App\Services\Store\Preview\Sources;

use App\Models\Order;
use App\Services\Documents\BarcodeLabel;
use App\Services\Documents\DocumentIdentity;
use App\Services\Documents\DocumentLanguage;
use App\Services\Documents\DocumentRenderer;
use App\Services\Documents\PdfFactory;
use App\Services\Localization\ShopClock;
use App\Services\Localization\SizeFormatter;
use App\Services\Store\Preview\PdfPreview;
use App\Services\Store\Preview\PreviewSource;
use App\Services\Store\Preview\SampleRecords;
use App\Settings\DocumentSettings;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * The order documents of the shop in the styleguide: summary, workshop sheets, picking lists, delivery note and the labels.
 */
final class OrderPdfPreviews implements PreviewSource
{
    private const string UNIT_PIECE = 'piece';

    public function mails(): array
    {
        return [];
    }

    public function pdfs(): array
    {
        return [
            'order-summary' => fn (SampleRecords $sample): PdfPreview => $this->preview(
                fn (): string => $this->renderer()->orderSummaryHtml($sample->order()),
                fn (): string => $this->renderer()->orderSummaryPdf($sample->order()),
            ),
            'production-sheet' => fn (SampleRecords $sample): PdfPreview => $this->productionSheet($sample, false, false),
            'production-sheet--with-prices' => fn (SampleRecords $sample): PdfPreview => $this->productionSheet($sample, true, false),
            'production-sheet--with-customer' => fn (SampleRecords $sample): PdfPreview => $this->productionSheet($sample, false, true),
            'production-sheet--with-prices-and-customer' => fn (SampleRecords $sample): PdfPreview => $this->productionSheet($sample, true, true),
            'picking-list' => fn (SampleRecords $sample): PdfPreview => $this->preview(
                fn (): string => $this->renderer()->pickingListHtml($sample->order()),
                fn (): string => $this->renderer()->pickingListPdf($sample->order()),
            ),
            'consolidated-picking-list' => fn (SampleRecords $sample): PdfPreview => $this->consolidated($sample->order()),
            'delivery-note' => fn (SampleRecords $sample): PdfPreview => $this->deliveryNote($sample, false),
            'delivery-note--with-recipient' => fn (SampleRecords $sample): PdfPreview => $this->deliveryNote($sample, true),
            'shipping-label' => fn (SampleRecords $sample): PdfPreview => $this->shippingLabel($sample, false),
            'shipping-label--with-recipient' => fn (SampleRecords $sample): PdfPreview => $this->shippingLabel($sample, true),
            'barcode-labels' => fn (SampleRecords $sample): PdfPreview => $this->barcodeLabels($sample->order(), many: true),
            'barcode-labels--single' => fn (SampleRecords $sample): PdfPreview => $this->barcodeLabels($sample->order(), many: false),
        ];
    }

    private function productionSheet(SampleRecords $sample, bool $withPrices, bool $withCustomer): PdfPreview
    {
        return $this->preview(
            fn (): string => $this->renderer()->productionSheetHtml($sample->order(), $withPrices, $withCustomer),
            fn (): string => $this->renderer()->productionSheetPdf($sample->order(), $withPrices, $withCustomer),
        );
    }

    private function deliveryNote(SampleRecords $sample, bool $withRecipient): PdfPreview
    {
        return $this->preview(
            fn (): string => $this->renderer()->deliveryNoteHtml($sample->shipment(), $withRecipient),
            fn (): string => $this->renderer()->deliveryNotePdf($sample->shipment(), $withRecipient),
        );
    }

    private function shippingLabel(SampleRecords $sample, bool $withRecipient): PdfPreview
    {
        return $this->preview(
            fn (): string => $this->renderer()->shippingLabelHtml($sample->shipment(), $withRecipient),
            fn (): string => $this->renderer()->shippingLabelPdf($sample->shipment(), $withRecipient),
        );
    }

    private function barcodeLabels(Order $order, bool $many): PdfPreview
    {
        $labels = fn (): array => $this->labelsOf($order, $many);

        return $this->preview(
            fn (): string => $this->renderer()->barcodeLabelsHtml($labels()),
            fn (): string => $this->renderer()->barcodeLabelsPdf($labels()),
        );
    }

    /**
     * One label per order line (or only the first), the way the packing screen prints them.
     *
     * @return non-empty-list<BarcodeLabel>
     */
    private function labelsOf(Order $order, bool $many): array
    {
        $locale = app(DocumentSettings::class)->internal_locale;
        $sizes = app(SizeFormatter::class);
        $lines = DB::table('order_items')->where('order_id', $order->id)->orderBy('line_no')->limit($many ? 1000 : 1)->get();
        $labels = [];

        foreach ($lines as $line) {
            $labels[] = new BarcodeLabel(
                (string) $line->sku_snapshot,
                (string) $line->product_title_snapshot,
                $line->width_mm === null ? null : $sizes->millimetreSize((int) $line->width_mm, (int) $line->height_mm, $locale),
                (int) $line->quantity,
            );
        }

        return $labels === [] ? [new BarcodeLabel('SAMPLE-SKU', 'Sample')] : $labels;
    }

    /**
     * The warehouse pick list of the open orders added together; there is no renderer for it yet, so the template is fed here
     * from the same reservations the single picking list reads.
     */
    private function consolidated(Order $order): PdfPreview
    {
        $html = fn (): string => $this->consolidatedHtml($order);

        return $this->preview(
            $html,
            fn (): string => app(PdfFactory::class)->render($html(), pageNumberLocale: app(DocumentSettings::class)->internal_locale),
        );
    }

    private function consolidatedHtml(Order $order): string
    {
        $locale = app(DocumentSettings::class)->internal_locale;
        $rows = [];

        foreach (DB::table('inventory_reservations as r')->join('inventory_levels as l', 'l.id', '=', 'r.inventory_level_id')->join('materials as m', 'm.id', '=', 'l.material_id')
            ->whereNull('r.closed_at')->orderBy('m.code_key')
            ->get(['r.order_id', 'm.code_key', 'm.name', 'm.unit', 'r.quantity', 'r.consumed_qty', 'r.released_qty']) as $row) {
            $code = (string) $row->code_key;
            $rows[$code] ??= ['code' => $code, 'name' => (string) $row->name, 'unit' => (string) $row->unit, 'quantity' => 0, 'orders' => []];
            $rows[$code]['quantity'] += (int) $row->quantity - (int) $row->consumed_qty - (int) $row->released_qty;
            $rows[$code]['orders'][(int) $row->order_id] = (string) DB::table('orders')->where('id', $row->order_id)->value('order_number');
        }

        $rows = array_map(static fn (array $row): array => ['orders' => array_values($row['orders'])] + $row, array_values($rows));

        return app(DocumentLanguage::class)->render('consolidated_picking_list', $locale, fn (): string => view('pdf.consolidated-picking-list', [
            'locale' => $locale,
            'identity' => app(DocumentIdentity::class)->for($locale),
            'printedAt' => app(ShopClock::class)->longDateTime(app(ShopClock::class)->now(), $locale),
            'orders' => count(array_unique(array_merge(...array_column($rows, 'orders') ?: [[$order->order_number]]))),
            'rows' => $rows !== [] ? $rows : $this->sampleRows($order),
        ])->render());
    }

    /**
     * When no material is reserved yet, the order's own lines stand in so the layout still shows.
     *
     * @return array<int, array{code: string, name: string, unit: string, quantity: int, orders: array{string}}>
     */
    private function sampleRows(Order $order): array
    {
        return DB::table('order_items')->where('order_id', $order->id)->orderBy('line_no')->get()->map(static fn (stdClass $line): array => [
            'code' => (string) $line->sku_snapshot,
            'name' => (string) $line->product_title_snapshot,
            'unit' => self::UNIT_PIECE,
            'quantity' => (int) $line->quantity,
            'orders' => [(string) $order->order_number],
        ])->values()->all();
    }

    private function renderer(): DocumentRenderer
    {
        return app(DocumentRenderer::class);
    }

    /**
     * @param  \Closure(): string  $html
     * @param  \Closure(): string  $pdf
     */
    private function preview(\Closure $html, \Closure $pdf): PdfPreview
    {
        return new PdfPreview($html, $pdf);
    }
}
