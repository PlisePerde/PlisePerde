<?php

declare(strict_types=1);

namespace App\Mail;

use App\Settings\GeneralSettings;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The password-reset message in the member's language and the shop's look (T-2.12.04). Transactional; the link is single-use and
 * expires with the broker's lifetime.
 */
final class PasswordResetMail extends ShopMail
{
    public function __construct(private readonly string $language, private readonly string $name, private readonly string $url, private readonly int $minutes) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.password_reset.subject', [], $this->language));
    }

    public function content(): Content
    {
        $brand = app(GeneralSettings::class)->brand_name;

        return new Content(view: 'mail.simple-notice', text: 'mail.simple-notice-text', with: [
            'locale' => $this->language, 'brand' => $brand,
            'heading' => __('mail.password_reset.subject', [], $this->language),
            'greeting' => __('mail.common.hello', ['name' => $this->name], $this->language),
            'body' => trans_choice('mail.password_reset.body', $this->minutes, ['minutes' => $this->minutes], $this->language),
            'url' => $this->url, 'button' => __('mail.password_reset.button', [], $this->language),
            'footer' => __('mail.password_reset.ignore', [], $this->language),
        ]);
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->language;
    }
}
