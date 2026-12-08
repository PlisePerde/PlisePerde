<?php

declare(strict_types=1);

namespace App\Mail;

use App\Settings\GeneralSettings;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * A team alert by e-mail (BLD-53): one sentence and a panel link, written in the panel language. It never carries
 * customer data.
 */
final class StaffAlertMail extends ShopMail
{
    public function __construct(private readonly string $title, private readonly string $url, private readonly string $buttonLabel) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->title);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.staff-alert', text: 'mail.staff-alert-text', with: [
            'brand' => app(GeneralSettings::class)->brand_name,
            'title' => $this->title,
            'open' => $this->buttonLabel,
            'url' => $this->url,
        ]);
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return config()->string('app.locale');
    }
}
