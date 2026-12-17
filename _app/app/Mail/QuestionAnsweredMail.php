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
 * A question was answered: a product question published (YRM-42), or a question sent from the FAQ search (spec 097, `site`).
 * The asker hears it in the language they asked in. Transactional.
 */
final class QuestionAnsweredMail extends ShopMail implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(private readonly string $language, private readonly string $question, private readonly string $answer, private readonly ?string $link, private readonly bool $site = false)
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
            // A site question was not about a product: its button opens the page it was asked on, and the footer says so.
            'texts' => $this->site ? 'review_mail.site_question' : 'review_mail.question',
        ]);
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->language;
    }
}
