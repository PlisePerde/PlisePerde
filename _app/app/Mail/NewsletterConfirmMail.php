<?php

declare(strict_types=1);

namespace App\Mail;

use App\Settings\GeneralSettings;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Asks the person to confirm the newsletter sign-up (double opt-in, IYS-08). Transactional: no commercial content (IYS-03).
 */
final class NewsletterConfirmMail extends ShopMail
{
    public function __construct(private readonly string $language, private readonly string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('newsletter.mail.subject', [], $this->language));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.newsletter-confirm', text: 'mail.newsletter-confirm-text', with: [
            'brand' => app(GeneralSettings::class)->brand_name,
            'locale' => $this->language,
            'hours' => config()->integer('newsletter.confirm_ttl_hours'),
            'url' => $this->url,
        ]);
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->language;
    }
}
