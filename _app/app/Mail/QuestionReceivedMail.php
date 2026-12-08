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
 * A product question was received (CK-028): the asker is told it is waiting for an answer, in the language they asked in. Transactional.
 */
final class QuestionReceivedMail extends ShopMail implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(private readonly string $language, private readonly string $question)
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
        return new Envelope(subject: __('received_mail.question.subject', [], $this->language));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.question-received', text: 'mail.question-received-text', with: [
            'brand' => app(GeneralSettings::class)->brand_name,
            'locale' => $this->language,
            'question' => $this->question,
        ]);
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->language;
    }
}
