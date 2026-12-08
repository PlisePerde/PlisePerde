<?php

declare(strict_types=1);

namespace App\Mail;

use App\Settings\GeneralSettings;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent once when a new member's e-mail address is verified (T-2.12.04). Transactional.
 */
final class WelcomeMail extends ShopMail
{
    public function __construct(private readonly string $language, private readonly string $name, private readonly string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.welcome.subject', [], $this->language));
    }

    public function content(): Content
    {
        $brand = app(GeneralSettings::class)->brand_name;

        return new Content(view: 'mail.simple-notice', text: 'mail.simple-notice-text', with: [
            'locale' => $this->language, 'brand' => $brand,
            'heading' => __('mail.welcome.subject', [], $this->language),
            'greeting' => __('mail.common.hello', ['name' => $this->name], $this->language),
            'body' => __('mail.welcome.body', ['brand' => $brand], $this->language),
            'url' => $this->url, 'button' => __('mail.welcome.button', [], $this->language),
            'footer' => __('mail.common.footer', ['brand' => $brand], $this->language),
        ]);
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->language;
    }
}
