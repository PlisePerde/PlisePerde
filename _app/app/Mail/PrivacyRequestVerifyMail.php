<?php

declare(strict_types=1);

namespace App\Mail;

use App\Settings\GeneralSettings;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Asks a guest to confirm that the data request came from them (transactional, no commercial content).
 */
final class PrivacyRequestVerifyMail extends ShopMail
{
    public function __construct(private readonly string $language, private readonly string $url, private readonly int $hours) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('privacy_request.mail.subject', [], $this->language));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.privacy-request-verify', text: 'mail.privacy-request-verify-text', with: [
            'brand' => app(GeneralSettings::class)->brand_name,
            'locale' => $this->language,
            'hours' => $this->hours,
            'url' => $this->url,
        ]);
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->language;
    }
}
