<?php

declare(strict_types=1);

namespace App\Mail;

use App\Settings\GeneralSettings;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The purchase order to the supplier's purchasing address, with the PDF attached (SAT-11). Team language.
 */
final class PurchaseOrderMail extends Mailable
{
    public function __construct(private readonly string $number, private readonly string $pdf) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: (string) __('admin_operations.purchase_mail.subject', ['number' => $this->number, 'brand' => app(GeneralSettings::class)->brand_name], config()->string('app.locale')));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.purchase-order', text: 'mail.purchase-order-text', with: [
            'brand' => app(GeneralSettings::class)->brand_name,
            'locale' => config()->string('app.locale'),
            'number' => $this->number,
        ]);
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        $pdf = $this->pdf;

        return [Attachment::fromData(static fn (): string => $pdf, $this->number.'.pdf')->withMime('application/pdf')];
    }
}
