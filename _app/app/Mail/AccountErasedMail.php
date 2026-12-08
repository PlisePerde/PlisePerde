<?php

declare(strict_types=1);

namespace App\Mail;

use App\Enums\QueueName;
use App\Settings\GeneralSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells a person that the account they asked to delete is gone (MUS-89). Transactional; it names nobody.
 */
final class AccountErasedMail extends ShopMail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(private readonly string $language)
    {
        $this->onQueue(QueueName::Notifications->value);
    }

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('customer_identity.erased.subject', [], $this->language));
    }

    public function content(): Content
    {
        $brand = app(GeneralSettings::class)->brand_name;

        return new Content(view: 'mail.simple-notice', text: 'mail.simple-notice-text', with: [
            'locale' => $this->language, 'brand' => $brand,
            'heading' => __('customer_identity.erased.subject', [], $this->language),
            'greeting' => '',
            'body' => __('customer_identity.erased.body', [], $this->language),
            'url' => null, 'button' => '',
            'footer' => __('mail.common.footer', ['brand' => $brand], $this->language),
        ]);
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->language;
    }
}
