<?php

declare(strict_types=1);

namespace App\Services\Warranty;

use App\Data\Documents\StoredDocument;
use App\Enums\DocumentType;
use App\Exceptions\Documents\MissingDocumentTranslationException;
use App\Models\Order;
use App\Services\Documents\DocumentArchive;
use App\Services\Documents\DocumentIdentity;
use App\Services\Documents\DocumentLanguage;
use App\Services\Documents\DocumentLinks;
use App\Services\Documents\DocumentLocale;
use App\Services\Documents\PdfFactory;
use App\Services\Documents\Qr;
use App\Services\Localization\SizeFormatter;
use App\Services\Orders\LineOptions;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * The digital warranty certificate (IAD-65, IAD-67, DOK-30): built from the order snapshot and the warranty register in the
 * customer's language, stored once as an unchangeable file and served from it afterwards. Its QR opens the service request
 * panel of the signed order page (IAD-69).
 */
final readonly class WarrantyCertificate
{
    private const string DOCUMENT_TYPE = 'warranty_certificate';

    /** The fragment of the order page that holds the service request panel. */
    public const string SERVICE_ANCHOR = 'service-request';

    public function __construct(
        private WarrantyRegistry $registry,
        private DocumentArchive $archive,
        private DocumentLocale $locales,
        private DocumentIdentity $identity,
        private Qr $qr,
        private DocumentLinks $links,
        private SizeFormatter $sizes,
        private LineOptions $options,
        private PdfFactory $pdf,
        private DocumentLanguage $language,
    ) {}

    /**
     * PDF bytes, or null while the order is not delivered or no line carries a warranty term.
     *
     * @throws MissingDocumentTranslationException
     */
    public function for(Order $order): ?string
    {
        return $this->stored($order)?->bytes;
    }

    /**
     * @throws MissingDocumentTranslationException
     */
    public function stored(Order $order): ?StoredDocument
    {
        if (! $this->registry->register($order)) {
            return null;
        }

        $deliveredAt = $this->registry->deliveredAt($order);

        if (! $deliveredAt instanceof CarbonImmutable || ! DB::table('warranty_registrations')->where('order_id', $order->id)->exists()) {
            return null;
        }

        $locale = $this->locales->forOrder($order);

        // The delivery moment names the version: a delivery taken back and made again gets a new certificate, never the old copy.
        return $this->archive->remember(DocumentType::WarrantyCertificate, 'order', $order->id, $locale, $order->order_number,
            fn (): string => $this->pdf->render($this->html($order, $deliveredAt, $locale), pageNumberLocale: $locale),
            $order->user_id, (string) $deliveredAt->getTimestamp());
    }

    public function hasTerms(Order $order): bool
    {
        return $this->registry->hasTerms($order);
    }

    public function deliveredAt(Order $order): ?CarbonImmutable
    {
        return $this->registry->deliveredAt($order);
    }

    public function html(Order $order, CarbonImmutable $deliveredAt, string $locale): string
    {
        $contact = DB::table('order_contacts')->where('order_id', $order->id)->first();

        return $this->language->render('warranty_certificate', $locale, fn (): string => view('pdf.warranty-certificate', [
            'locale' => $locale,
            'identity' => $this->identity->for($locale),
            'number' => $order->order_number,
            'customer' => $contact === null ? null : trim($contact->first_name.' '.$contact->last_name),
            'delivered' => CarbonImmutable::parse($this->registrationDay($order) ?? $deliveredAt->toDateString())->settings(['locale' => $locale])->isoFormat('LL'),
            'lines' => $this->lines($order, $locale),
            'qr' => $this->qr->dataUri($this->links->customerLink($order, self::DOCUMENT_TYPE).'#'.self::SERVICE_ANCHOR),
        ])->render());
    }

    private function registrationDay(Order $order): ?string
    {
        $day = DB::table('warranty_registrations')->where('order_id', $order->id)->max('start_date');

        return $day === null ? null : substr((string) $day, 0, 10);
    }

    /**
     * @return list<array{name: string, size: string|null, options: list<string>, terms: list<array{component: string, months: int, until: string}>}>
     */
    private function lines(Order $order, string $locale): array
    {
        $registrations = DB::table('warranty_registrations')->where('order_id', $order->id)->orderBy('component_key')->get()->groupBy('order_item_id');
        $lines = [];

        foreach (DB::table('order_items')->where('order_id', $order->id)->whereIn('id', $registrations->keys()->all())->orderBy('line_no')->get() as $item) {
            $lines[] = [
                'name' => (string) $item->product_title_snapshot,
                'size' => $item->width_mm === null ? null : $this->sizes->documentSize((int) $item->width_mm, (int) $item->height_mm, $locale),
                'options' => $this->options->labels($item),
                'terms' => array_values($registrations->get($item->id, collect())->map(static fn (stdClass $row): array => [
                    'component' => (string) $row->component_key,
                    'months' => (int) $row->warranty_months,
                    'until' => CarbonImmutable::parse((string) ($row->override_end_date ?? $row->end_date))->settings(['locale' => $locale])->isoFormat('LL'),
                ])->all()),
            ];
        }

        return $lines;
    }
}
