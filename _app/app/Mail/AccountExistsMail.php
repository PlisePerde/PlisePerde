<?php

declare(strict_types=1);

namespace App\Mail;

use App\Settings\GeneralSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Goes to the owner of an address when someone registers with it again (MUS-15): the form itself never tells the visitor that
 * the address is taken, so the real owner is told here instead. Transactional.
 */
final class AccountExistsMail extends ShopMail
{
    use Queueable;

    public function __construct(private readonly string $language, private readonly string $loginUrl, private readonly string $resetUrl) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.account_exists.subject', [], $this->language));
    }

    public function content(): Content
    {
        $brand = app(GeneralSettings::class)->brand_name;

        return new Content(view: 'mail.simple-notice', text: 'mail.simple-notice-text', with: [
            'locale' => $this->language, 'brand' => $brand,
            'heading' => __('mail.account_exists.subject', [], $this->language),
            'greeting' => '',
            'body' => __('mail.account_exists.body', ['reset' => $this->resetUrl], $this->language),
            'url' => $this->loginUrl, 'button' => __('mail.account_exists.button', [], $this->language),
            'footer' => __('mail.common.footer', ['brand' => $brand], $this->language),
        ]);
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->language;
    }
}
