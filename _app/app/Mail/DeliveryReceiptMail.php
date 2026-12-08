<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Appointment;
use App\Settings\GeneralSettings;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The delivery receipt sent to the customer once an installation visit is confirmed (HZM-42). Transactional; the PDF is attached.
 */
final class DeliveryReceiptMail extends ShopMail
{
    public function __construct(public readonly Appointment $appointment, private readonly string $pdf, private readonly string $fileName = 'delivery-receipt.pdf', private readonly ?string $warrantyUrl = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.delivery_receipt.subject', [], $this->appointment->locale));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.delivery-receipt', text: 'mail.delivery-receipt-text', with: [
            'brand' => app(GeneralSettings::class)->brand_name,
            'locale' => $this->appointment->locale,
            'name' => $this->appointment->contact_name,
            'warrantyUrl' => $this->warrantyUrl,
        ]);
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        if ($this->pdf === '') {
            return [];
        }

        $pdf = $this->pdf;

        return [Attachment::fromData(fn (): string => $pdf, $this->fileName)->withMime('application/pdf')];
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->appointment->locale;
    }
}
