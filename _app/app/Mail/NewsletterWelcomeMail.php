<?php

declare(strict_types=1);

namespace App\Mail;

use App\Settings\GeneralSettings;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

/**
 * The welcome after the newsletter sign-up is confirmed (CK-028). Commercial (IYS-01): it goes only to someone whose e-mail permission
 * is on record, carries the unsubscribe link and the one-click header, and is optional (off until a manager turns the template on).
 */
final class NewsletterWelcomeMail extends ShopMail
{
    public function __construct(private readonly string $language, private readonly string $unsubscribeLink) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('optional_mail.newsletter_welcome.subject', [], $this->language));
    }

    public function headers(): Headers
    {
        return new Headers(text: ['List-Unsubscribe' => '<'.$this->unsubscribeLink.'>', 'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click']);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.newsletter-welcome', text: 'mail.newsletter-welcome-text', with: [
            'brand' => app(GeneralSettings::class)->brand_name,
            'locale' => $this->language,
            'unsubscribeLink' => $this->unsubscribeLink,
        ]);
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->language;
    }
}
