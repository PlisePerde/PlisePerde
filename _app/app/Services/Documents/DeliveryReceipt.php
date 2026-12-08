<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Data\Documents\StoredDocument;
use App\Enums\DocumentType;
use App\Models\Appointment;
use App\Settings\GeneralSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * The delivery receipt of an installation visit (HZM-42): what was checked, how the customer confirmed and when, in the customer's
 * own language. It is built only from the stored confirmation, so it can never show more than the team recorded.
 */
final readonly class DeliveryReceipt
{
    public function __construct(private GeneralSettings $general, private DocumentIdentity $identity, private PdfFactory $pdf, private DocumentArchive $archive, private DocumentLocale $locales, private DocumentLanguage $language) {}

    /**
     * The stored receipt of a confirmed visit, made once in the customer's language (DOK-10, DOK-30).
     */
    public function stored(Appointment $appointment): StoredDocument
    {
        $locale = $this->locales->resolve($appointment->user_id === null ? null : (int) $appointment->user_id, $appointment->locale);

        return $this->archive->remember(DocumentType::DeliveryReceipt, 'appointment', (int) $appointment->id, $locale, (string) $appointment->public_id,
            fn (): string => $this->pdf($appointment, $locale), $appointment->user_id === null ? null : (int) $appointment->user_id)
            ?? throw new RuntimeException('A delivery receipt is always renderable.');
    }

    public function html(Appointment $appointment, ?string $locale = null): string
    {
        $locale ??= $appointment->locale;
        $confirmation = DB::table('delivery_confirmations')->where('appointment_id', $appointment->id)->first();

        if ($confirmation === null) {
            throw new RuntimeException('The visit has no delivery confirmation.');
        }

        $order = $appointment->order_id === null ? null : DB::table('orders')->where('id', $appointment->order_id)->value('order_number');
        /** @var list<array{label: string, checked: bool}> $items */
        $items = (array) json_decode((string) $confirmation->checklist_snapshot, true, 512, JSON_THROW_ON_ERROR);

        $moment = now()->parse((string) $confirmation->confirmed_at, 'UTC')->setTimezone($this->general->timezone);
        $moment->locale($locale);

        return $this->language->render('delivery_receipt', $locale, fn (): string => view('pdf.delivery-receipt', [
            'locale' => $locale,
            'identity' => $this->identity->for($locale),
            'number' => $order,
            'name' => $appointment->contact_name,
            'method' => (string) $confirmation->method,
            'signer' => $confirmation->signer_name,
            'confirmedAt' => $moment->isoFormat('LLLL'),
            'items' => $items,
            'signature' => is_string($confirmation->signature_path) && Storage::disk('local')->exists($confirmation->signature_path) ? 'data:image/png;base64,'.base64_encode((string) Storage::disk('local')->get($confirmation->signature_path)) : null,
        ])->render());
    }

    public function pdf(Appointment $appointment, ?string $locale = null): string
    {
        $locale ??= $appointment->locale;

        return $this->pdf->render($this->html($appointment, $locale), pageNumberLocale: $locale);
    }
}
