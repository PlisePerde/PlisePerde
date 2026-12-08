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
 * A product question was answered and published (YRM-42): the asker hears it in the language they asked in. Transactional.
 */
final class QuestionAnsweredMail extends ShopMail implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(private readonly string $language, private readonly string $question, private readonly string $answer, private readonly ?string $link)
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
        return new Envelope(subject: __('review_mail.question.subject', [], $this->language));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.question-answered', text: 'mail.question-answered-text', with: [
            'brand' => app(GeneralSettings::class)->brand_name,
            'locale' => $this->language,
            'question' => $this->question,
            'answer' => $this->answer,
            'link' => $this->link,
        ]);
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->language;
    }
}
