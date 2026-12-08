<?php

declare(strict_types=1);

namespace App\Services\Store\Preview\Sources;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Material;
use App\Models\Order;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Documents\DeliveryReceipt;
use App\Services\Documents\InstallationSheet;
use App\Services\Documents\PdfFactory;
use App\Services\Legal\LegalDocumentFiller;
use App\Services\Privacy\PersonalDataExport;
use App\Services\Privacy\PersonalDataPdfRows;
use App\Services\Purchasing\PurchaseOrderDocument;
use App\Services\Store\Preview\PdfPreview;
use App\Services\Store\Preview\PreviewSource;
use App\Services\Store\Preview\SampleRecords;
use App\Services\Warranty\WarrantyCertificate;
use App\Services\Warranty\WarrantyRegistry;
use App\Settings\DocumentSettings;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\DB;

/**
 * Previews of the stored and downloadable files: delivery receipt, installation sheet, contract copy, personal data export,
 * purchase order and warranty certificate. Every record they need is made inside the open sample transaction.
 */
final class FilePdfPreviews implements PreviewSource
{
    private const string CURRENCY = 'TRY';

    private const int CURRENCY_EXPONENT = 2;

    private const string LEGAL_BODY = "{order.number} numaralı sipariş için satıcı: {seller.title}\n\nAlıcı: {buyer.name}\nAdres: {buyer.address}\n\nSipariş kalemleri:\n{order.lines}\n\nToplam: {order.total}\nÖdeme yöntemi: {order.payment_method}";

    /**
     * @return array<string, \Closure(SampleRecords): Mailable>
     */
    public function mails(): array
    {
        return [];
    }

    /**
     * @return array<string, \Closure(SampleRecords): PdfPreview>
     */
    public function pdfs(): array
    {
        return [
            'delivery-receipt' => function (SampleRecords $sample): PdfPreview {
                $appointment = $this->confirmedVisit($sample->order());
                DB::table('delivery_confirmations')->insert([
                    'order_id' => $appointment->order_id, 'appointment_id' => $appointment->id, 'method' => 'sms_code', 'signer_name' => $appointment->contact_name,
                    'checklist_snapshot' => json_encode([['label' => 'Ürünler eksiksiz teslim edildi', 'checked' => true], ['label' => 'Montaj temiz bırakıldı', 'checked' => true], ['label' => 'Kullanım anlatıldı', 'checked' => false]], JSON_THROW_ON_ERROR),
                    'confirmed_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                ]);
                $receipt = app(DeliveryReceipt::class);

                return new PdfPreview(static fn (): string => $receipt->html($appointment), static fn (): string => $receipt->pdf($appointment));
            },
            'installation-sheet' => function (SampleRecords $sample): PdfPreview {
                $appointment = $this->confirmedVisit($sample->order());
                $sheet = app(InstallationSheet::class);

                return new PdfPreview(static fn (): string => $sheet->html($appointment), static fn (): string => app(PdfFactory::class)->render($sheet->html($appointment), pageNumberLocale: app(DocumentSettings::class)->internal_locale));
            },
            'legal-document' => function (SampleRecords $sample): PdfPreview {
                $order = $sample->order();
                $filler = app(LegalDocumentFiller::class);
                $html = fn (): string => $filler->html('Mesafeli Satış Sözleşmesi', $this->filledLegalBody($filler, $order), app()->getLocale());

                return new PdfPreview($html, fn (): string => app(PdfFactory::class)->render($html(), pageNumberLocale: app()->getLocale()));
            },
            'personal-data' => function (SampleRecords $sample): PdfPreview {
                $user = $sample->user();
                $html = fn (): string => $this->personalDataHtml($user);

                return new PdfPreview($html, fn (): string => app(PdfFactory::class)->render($html()));
            },
            'purchase-order' => function (): PdfPreview {
                $publicId = $this->purchaseOrder()->public_id;
                $document = app(PurchaseOrderDocument::class);

                return new PdfPreview(static fn (): string => $document->html($publicId), static fn (): string => $document->pdf($publicId));
            },
            'warranty-certificate' => function (SampleRecords $sample): PdfPreview {
                $order = $sample->order();
                $deliveredAt = $this->deliveredWithWarranty($order);
                $certificate = app(WarrantyCertificate::class);
                $locale = app()->getLocale();
                $html = static fn (): string => $certificate->html($order, $deliveredAt, $locale);

                return new PdfPreview($html, static fn (): string => app(PdfFactory::class)->render($html(), pageNumberLocale: $locale));
            },
        ];
    }

    private function confirmedVisit(Order $order): Appointment
    {
        $appointment = new Appointment([
            'kind' => 'installation', 'order_id' => $order->id, 'user_id' => $order->user_id, 'contact_name' => 'Ayşe Yılmaz', 'contact_phone' => '+905320000000',
            'locale' => app()->getLocale(), 'note' => 'Zil çalışmıyor, lütfen arayın.',
            'address_snapshot' => ['address_line' => 'Örnek Sokak No: 12 Daire: 4', 'neighbourhood' => 'Örnek Mahallesi', 'district' => 'Kadıköy', 'province' => 'İstanbul'],
        ]);
        $appointment->forceFill([
            'status' => AppointmentStatus::Confirmed->value,
            'scheduled_start_at' => now()->addDays(2)->setTime(10, 0), 'scheduled_end_at' => now()->addDays(2)->setTime(12, 0),
        ])->save();

        return $appointment;
    }

    private function filledLegalBody(LegalDocumentFiller $filler, Order $order): string
    {
        return $filler->fill(self::LEGAL_BODY, $order);
    }

    private function personalDataHtml(User $user): string
    {
        $locale = $user->preferred_locale ?? app()->getLocale();
        $data = app(PersonalDataExport::class)->data($user);

        return view('pdf.personal-data', ['brand' => app(GeneralSettings::class)->brand_name, 'locale' => $locale] + app(PersonalDataPdfRows::class)->document($data, $locale))->render();
    }

    private function purchaseOrder(): PurchaseOrder
    {
        $supplier = new Supplier([
            'name' => 'Örnek Kumaş Tedarik A.Ş.', 'tax_number' => '1234567890', 'tax_office' => 'Kadıköy', 'contact_name' => 'Mehmet Demir',
            'email' => 'tedarik@example.test', 'phone' => '+905320000001', 'payment_terms' => '30 gün vadeli', 'default_lead_days' => 7, 'currency_code' => self::CURRENCY, 'is_active' => true,
        ]);
        $supplier->save();
        $order = new PurchaseOrder([
            'po_number' => 'PO-SAMPLE-0001', 'supplier_id' => $supplier->id, 'status' => 'sent', 'currency_code' => self::CURRENCY, 'currency_exponent' => self::CURRENCY_EXPONENT,
            'subtotal_minor' => 0, 'tax_minor' => 0, 'total_minor' => 0, 'ordered_at' => now(), 'expected_date' => now()->addDays(7)->toDateString(),
        ]);
        $order->save();
        $total = 0;

        foreach ([['SAMPLE-FABRIC', 'Polyester Plise Kumaş', 'mm2', 25_000_000, 120_000], ['SAMPLE-RAIL', 'Alüminyum Ray', 'piece', 40, 85_000]] as $number => [$code, $name, $unit, $quantity, $lineTotal]) {
            $material = Material::query()->create(['code_key' => $code, 'name' => $name, 'kind' => $unit === 'piece' ? 'profile' : 'fabric', 'unit' => $unit, 'is_active' => true]);
            new PurchaseOrderItem([
                'purchase_order_id' => $order->id, 'line_no' => $number + 1, 'material_id' => $material->id, 'ordered_qty' => $quantity, 'expected_date' => now()->addDays(7)->toDateString(),
                'unit_price_minor' => $lineTotal, 'price_unit_qty' => $quantity, 'line_total_minor' => $lineTotal,
            ])->save();
            $total += $lineTotal;
        }

        DB::table('purchase_orders')->where('id', $order->id)->update(['subtotal_minor' => $total, 'total_minor' => $total]);

        return $order;
    }

    /**
     * Gives the sample order's lines a warranty term, marks the order delivered a month ago and registers the warranty.
     */
    private function deliveredWithWarranty(Order $order): CarbonImmutable
    {
        $deliveredAt = CarbonImmutable::now('UTC')->subMonth();

        DB::table('order_items')->where('order_id', $order->id)->update(['warranty_snapshot' => json_encode([['component' => 'fabric', 'months' => 24], ['component' => 'mechanism', 'months' => 12]], JSON_THROW_ON_ERROR)]);
        DB::table('order_status_history')->insert([
            'order_id' => $order->id, 'from_status' => 'shipped', 'to_status' => 'delivered', 'operation_key' => 'styleguide-sample:delivered:'.$order->id,
            'reason_code' => 'delivered', 'actor_type' => 'system', 'occurred_at' => $deliveredAt,
        ]);
        app(WarrantyRegistry::class)->register($order);

        return $deliveredAt;
    }
}
