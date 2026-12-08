<?php

declare(strict_types=1);

namespace App\Services\Purchasing;

use App\Services\Documents\DocumentIdentity;
use App\Services\Documents\PdfFactory;
use App\Services\Inventory\MaterialQuantity;
use App\Services\Localization\MoneyFormatter;
use App\ValueObjects\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The purchase order as the supplier gets it (SAT-11): number, lines in base units with their prices without VAT and the
 * expected dates, in the team language.
 */
final readonly class PurchaseOrderDocument
{
    public function __construct(private MoneyFormatter $money, private PdfFactory $pdf, private DocumentIdentity $identity) {}

    public function html(string $publicId): string
    {
        $order = DB::table('purchase_orders as o')->join('suppliers as s', 's.id', '=', 'o.supplier_id')->where('o.public_id', $publicId)
            ->select('o.*', 's.name as supplier_name', 's.tax_number as supplier_tax_number', 's.tax_office as supplier_tax_office', 's.contact_name', 's.payment_terms as supplier_payment_terms')->firstOrFail();
        $locale = config()->string('app.locale');
        $identity = $this->identity->for($locale);
        $format = fn (int $minor): string => $this->money->format(Money::ofMinor($minor, (string) $order->currency_code, (int) $order->currency_exponent), $locale, exact: true);
        $day = static fn (mixed $date): string => $date === null ? '—' : CarbonImmutable::parse((string) $date)->format(config()->string('regional.date_format'));

        return view('pdf.purchase-order', [
            'locale' => $locale,
            'identity' => $identity,
            'deliveryAddress' => $identity['business'][0] ?? null,
            'paymentTerms' => $order->supplier_payment_terms,
            'number' => (string) $order->po_number,
            'date' => $day($order->ordered_at ?? $order->created_at),
            'supplier' => ['name' => (string) $order->supplier_name, 'contact' => $order->contact_name, 'tax_office' => $order->supplier_tax_office, 'tax_number' => $order->supplier_tax_number],
            'lines' => DB::table('purchase_order_items as i')->join('materials as m', 'm.id', '=', 'i.material_id')
                ->leftJoin('supplier_materials as sm', static fn ($join) => $join->on('sm.material_id', '=', 'i.material_id')->where('sm.supplier_id', '=', $order->supplier_id))
                ->where('i.purchase_order_id', $order->id)->orderBy('i.line_no')
                ->get(['i.line_no', 'i.ordered_qty', 'i.line_total_minor', 'i.expected_date', 'm.code_key', 'm.name', 'm.unit', 'sm.supplier_sku'])
                ->map(static fn (object $line): array => [
                    'no' => (int) $line->line_no, 'code' => (string) $line->code_key, 'supplier_sku' => $line->supplier_sku, 'name' => (string) $line->name,
                    'quantity' => MaterialQuantity::format((int) $line->ordered_qty, (string) $line->unit), 'total' => $format((int) $line->line_total_minor), 'expected' => $day($line->expected_date),
                ])->all(),
            'total' => $format((int) $order->total_minor),
        ])->render();
    }

    public function pdf(string $publicId): string
    {
        return $this->pdf->render($this->html($publicId));
    }
}
