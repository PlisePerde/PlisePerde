<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\DealerApplication;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells an applicant their dealer application was received, approved or turned down (B2B-49…51). Transactional: no offer.
 */
final class DealerApplicationMail extends ShopMail
{
    public function __construct(private readonly string $language, private readonly string $status, private readonly string $contactName, private readonly ?string $note, private readonly ?string $dealerCode = null) {}

    public function envelope(): Envelope
    {
        // A question is answered by replying, so the reply has to reach the shop's contact address.
        $contact = $this->status === DealerApplication::INFO_REQUESTED ? app(ContactSettings::class)->email : '';

        return new Envelope(replyTo: $contact === '' ? [] : [new Address($contact)], subject: __('mail.dealer.'.$this->status.'.subject', [], $this->language));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.dealer-application', text: 'mail.dealer-application-text', with: [
            'brand' => app(GeneralSettings::class)->brand_name,
            'locale' => $this->language,
            'status' => $this->status,
            'name' => $this->contactName,
            'note' => $this->note,
            'dealerCode' => $this->dealerCode,
        ]);
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->language;
    }
}
