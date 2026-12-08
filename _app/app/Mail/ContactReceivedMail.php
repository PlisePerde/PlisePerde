<?php

declare(strict_types=1);

namespace App\Mail;

use App\Enums\QueueName;
use App\Settings\GeneralSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The automatic answer to the contact form (CK-028): "we received your message". Transactional, in the language of the form,
 * and it never repeats the message text.
 */
final class ContactReceivedMail extends ShopMail implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(private readonly string $language, private readonly string $contactName)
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
        return new Envelope(subject: __('received_mail.contact.subject', [], $this->language));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.contact-received', text: 'mail.contact-received-text', with: [
            'brand' => app(GeneralSettings::class)->brand_name,
            'locale' => $this->language,
            'name' => $this->contactName,
        ]);
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->language;
    }
}
