<?php

declare(strict_types=1);

namespace App\Services\Faq;

use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Enums\FaqQuestionStatus;
use App\Filament\Resources\FaqQuestions\FaqQuestionResource;
use App\Mail\QuestionAnsweredMail;
use App\Models\FaqQuestion;
use App\Models\SeoMetadata;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Identity\EmailKey;
use App\Services\Messaging\MessageKey;
use App\Services\Notifications\StaffAlerts;
use App\Services\Seo\SeoMetadataStore;
use App\ValueObjects\SeoTarget;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Questions sent from the FAQ search (spec 097). A visitor asks; the team is told in the panel; a moderator answers by e-mail and
 * may copy the question and its answer into the FAQ list of a page (`seo.{locale}.faq`, the only place questions are shown,
 * AGENTS rule 17). Every step is audited; a mail or alert failure never undoes the question or the answer.
 */
final readonly class FaqQuestionService
{
    /** The permission of the panel screen; its holders hear of a new question (BLD-54). */
    public const string PERMISSION = 'ViewAny:FaqQuestion';

    public function __construct(private AuditLogger $audit, private StaffAlerts $alerts) {}

    public function ask(string $name, string $email, string $question, string $locale, ?string $askedOn): FaqQuestion
    {
        $record = FaqQuestion::query()->create([
            'locale' => $locale,
            'asker_name' => mb_substr(trim($name), 0, 100),
            'asker_email' => EmailKey::of($email),
            'question' => mb_substr(trim($question), 0, config()->integer('faq.question_max_chars')),
            'asked_on' => $askedOn === null ? null : mb_substr($askedOn, 0, 2048),
            'status' => FaqQuestionStatus::Pending,
        ]);

        $this->alerts->toHolders(self::PERMISSION, new StaffNotice(
            (string) __('faq_questions.alert.title', [], config()->string('app.locale')),
            StaffNoticeLevel::Info,
            mb_strimwidth($record->question, 0, 160, '…'),
            (string) __('faq_questions.alert.action', [], config()->string('app.locale')),
            FaqQuestionResource::getUrl('view', ['record' => $record], panel: 'admin'),
        ));

        return $record;
    }

    /**
     * Answers by e-mail in the language the visitor asked in. Writing the answer again sends it again: the visitor gets the
     * corrected text, and the first answer's time stays.
     */
    public function answer(FaqQuestion $question, string $answer, User $actor): void
    {
        $answer = trim($answer);

        if ($answer === '') {
            throw ValidationException::withMessages(['answer' => __('faq_questions.errors.empty_answer')]);
        }

        $question->fill([
            'answer' => $answer,
            'answered_by_user_id' => $actor->id,
            'answered_at' => $question->answered_at ?? now(),
            'status' => FaqQuestionStatus::Answered,
        ])->save();

        $this->audit->record('faq_question', 'answered', 'FAQ question answered', ['question' => $question->public_id], $question, $actor);

        if ($question->asker_email === null) {
            return;
        }

        try {
            $link = $question->asked_on === null ? null : rtrim(config()->string('app.url'), '/').$question->asked_on;
            $mail = new QuestionAnsweredMail($question->locale, $question->question, $answer, $link, site: true);
            Mail::to($question->asker_email)->queue(MessageKey::tag($mail, MessageKey::of('question_answered', 'faq_question', $question->public_id, (string) $question->updated_at?->getTimestamp(), 'mail')));
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    public function reject(FaqQuestion $question, User $actor): void
    {
        $question->fill(['status' => FaqQuestionStatus::Rejected])->save();
        $this->audit->record('faq_question', 'rejected', 'FAQ question set aside', ['question' => $question->public_id], $question, $actor);
    }

    /**
     * Adds the question and its answer to the end of a page's FAQ list in the question's language. A full list, or the same
     * question already on it, is refused with a message the moderator can act on.
     */
    public function addToFaq(FaqQuestion $question, SeoTarget $target, string $text, string $answer, User $actor): void
    {
        $text = trim($text);
        $answer = trim($answer);

        if ($text === '' || $answer === '' || mb_strlen($text) > SeoMetadataStore::MAX_QUESTION_LENGTH || mb_strlen($answer) > SeoMetadataStore::MAX_ANSWER_LENGTH) {
            throw ValidationException::withMessages(['faq_answer' => __('faq_questions.errors.length', ['question' => SeoMetadataStore::MAX_QUESTION_LENGTH, 'answer' => SeoMetadataStore::MAX_ANSWER_LENGTH])]);
        }

        DB::transaction(function () use ($question, $target, $text, $answer, $actor): void {
            $row = SeoMetadata::query()->where($target->column, $target->value)->where('locale', $question->locale)->lockForUpdate()->first()
                ?? new SeoMetadata([$target->column => $target->value, 'locale' => $question->locale]);
            $items = $row->faq ?? [];

            if (count($items) >= SeoMetadataStore::MAX_QUESTIONS) {
                throw ValidationException::withMessages(['target' => __('faq_questions.errors.full', ['count' => SeoMetadataStore::MAX_QUESTIONS])]);
            }

            if (in_array($text, array_column($items, 'question'), true)) {
                throw ValidationException::withMessages(['faq_question' => __('faq_questions.errors.duplicate')]);
            }

            $row->fill(['faq' => [...$items, ['question' => $text, 'answer' => $answer]]])->save();
            $question->fill(['listed_on' => $target->key()])->save();
            $this->audit->record('faq_question', 'listed', 'FAQ question added to a page', ['question' => $question->public_id, 'target' => $target->key(), 'locale' => $question->locale], $question, $actor);
        });
    }
}
