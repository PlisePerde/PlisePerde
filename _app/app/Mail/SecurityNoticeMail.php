<?php

declare(strict_types=1);

namespace App\Mail;

use App\Enums\QueueName;
use App\Enums\SecurityChange;
use App\Settings\GeneralSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Warns a member that the password, e-mail address or phone number of the account changed, so a change they did not make is noticed
 * (MUS-69). Transactional; it never carries the new password or a link that changes anything.
 */
final class SecurityNoticeMail extends ShopMail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(private readonly string $language, public readonly SecurityChange $change, private readonly string $accountUrl)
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
        return new Envelope(subject: __('customer_identity.notice.'.$this->change->value.'.subject', [], $this->language));
    }

    public function content(): Content
    {
        $brand = app(GeneralSettings::class)->brand_name;

        return new Content(view: 'mail.simple-notice', text: 'mail.simple-notice-text', with: [
            'locale' => $this->language, 'brand' => $brand,
            'heading' => __('customer_identity.notice.'.$this->change->value.'.subject', [], $this->language),
            'greeting' => '',
            'body' => __('customer_identity.notice.'.$this->change->value.'.body', [], $this->language),
            'url' => $this->accountUrl, 'button' => __('customer_identity.notice.button', [], $this->language),
            'footer' => __('mail.common.footer', ['brand' => $brand], $this->language),
        ]);
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->language;
    }
}
