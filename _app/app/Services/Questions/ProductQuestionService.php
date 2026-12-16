<?php

declare(strict_types=1);

namespace App\Services\Questions;

use App\Enums\ProductQuestionStatus;
use App\Exceptions\Questions\QuestionException;
use App\Models\Product;
use App\Models\ProductQuestion;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Cache\RequestMemo;
use App\Services\Identity\EmailKey;
use App\Services\Reviews\ContactDetailMask;
use App\Services\Reviews\ReviewCache;
use App\Services\Reviews\ReviewService;
use App\Settings\ReviewSettings;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Product questions (T-4.3.05): a visitor asks, a moderator answers and publishes; nothing is public before that. The
 * asker's e-mail stays private. Every moderation step is audited like review moderation.
 */
final readonly class ProductQuestionService
{
    private const int REOPEN_REASON_MAX = 500;

    /** The states a question can be answered or rejected from; a rejected one only comes back through reopen(). */
    private const array MODERATABLE = [ProductQuestionStatus::Pending, ProductQuestionStatus::Answered, ProductQuestionStatus::Published];

    public function __construct(private ReviewSettings $settings, private AuditLogger $audit, private ReviewCache $cache, private RequestMemo $memo) {}

    /**
     * @return string public id of the new (pending) question
     *
     * @throws QuestionException
     */
    public function ask(Product $product, string $displayName, ?string $email, ?int $userId, string $question, string $locale): string
    {
        $question = trim($question);
        $max = $this->settings->question_max_chars ?? config()->integer('reviews.question_max_chars');

        if ($question === '' || mb_strlen($question) > $max) {
            throw QuestionException::badLength($max);
        }

        $email = $email === null || trim($email) === '' ? null : EmailKey::of($email);

        if ($userId === null && $email === null) {
            throw QuestionException::needsContact();
        }

        $publicId = Str::upper((string) Str::ulid());
        DB::table('product_questions')->insert([
            'public_id' => $publicId, 'product_id' => $product->id, 'user_id' => $userId, 'asker_email' => $email, 'asker_display_name' => mb_substr(trim($displayName) === '' ? (string) __('reviews.anonymous', [], $locale) : trim($displayName), 0, 100),
            'locale' => $locale, 'question' => $question, 'status' => ProductQuestionStatus::Pending->value, 'created_at' => now(), 'updated_at' => now(),
        ]);
        app(QuestionReceivedNotifier::class)->send($publicId);

        return $publicId;
    }

    /**
     * Answers and publishes in one step; an already published answer can be edited the same way. The asker is told once, when
     * the question goes public (YRM-42).
     *
     * @throws QuestionException
     */
    public function answer(string $publicId, string $answer, int $actorId): void
    {
        $answer = trim($answer);

        if ($answer === '') {
            throw QuestionException::emptyAnswer();
        }

        // The first answer keeps its time, so editing it later never changes the response time (YRM-44).
        $firstTime = DB::table('product_questions')->where('public_id', $publicId)->whereNull('answered_at')->exists();
        $from = $this->move($publicId, self::MODERATABLE, ProductQuestionStatus::Published, $actorId, ['answer' => $answer, 'answered_by_user_id' => $actorId] + ($firstTime ? ['answered_at' => now()] : []));

        if ($from !== ProductQuestionStatus::Published) {
            app(QuestionAnswerNotifier::class)->send($publicId);
        }
    }

    /**
     * @param  string  $reason  one of ReviewService::REJECT_REASONS (YRM-41: `personal_data` for a question that names a person)
     *
     * @throws QuestionException
     */
    public function reject(string $publicId, int $actorId, string $reason): void
    {
        if (! in_array($reason, ReviewService::REJECT_REASONS, true)) {
            throw QuestionException::reasonRequired();
        }

        $this->move($publicId, self::MODERATABLE, ProductQuestionStatus::Rejected, $actorId, ['reject_reason' => $reason]);
    }

    /**
     * Takes a rejected question back into the waiting queue, because a rejection can be a mistake (Z-04). Nothing is published
     * by this; the reason is kept in the audit log.
     *
     * @throws QuestionException
     */
    public function reopen(string $publicId, string $reason, int $actorId): void
    {
        $reason = mb_substr(trim($reason), 0, self::REOPEN_REASON_MAX);

        if ($reason === '') {
            throw QuestionException::reasonRequired();
        }

        $this->move($publicId, [ProductQuestionStatus::Rejected], ProductQuestionStatus::Pending, $actorId, ['reject_reason' => null], ['reason' => $reason]);
    }

    /**
     * One vote per voter and question (YRM-45); voting the other way moves the voter's vote. The counters move in the same
     * transaction as the vote row.
     *
     * @return bool true when the vote counts changed, false when this voter had already voted that way
     */
    public function vote(string $publicId, string $voterKey, bool $helpful): bool
    {
        return DB::transaction(function () use ($publicId, $voterKey, $helpful): bool {
            $question = DB::table('product_questions')->where('public_id', $publicId)->where('status', ProductQuestionStatus::Published->value)->lockForUpdate()->first(['id']);
            $question ?? throw (new ModelNotFoundException)->setModel(ProductQuestion::class);

            $inserted = DB::table('product_question_votes')->insertOrIgnore(['product_question_id' => $question->id, 'voter_key' => $voterKey, 'is_helpful' => $helpful, 'created_at' => now()]);

            if ($inserted === 0) {
                $changed = DB::table('product_question_votes')->where('product_question_id', $question->id)->where('voter_key', $voterKey)->where('is_helpful', ! $helpful)->update(['is_helpful' => $helpful]);

                if ($changed === 0) {
                    return false;
                }

                DB::table('product_questions')->where('id', $question->id)->decrement($helpful ? 'unhelpful_count' : 'helpful_count');
            }

            DB::table('product_questions')->where('id', $question->id)->increment($helpful ? 'helpful_count' : 'unhelpful_count');
            $this->cache->pagesChanged();

            return true;
        });
    }

    /**
     * Pseudonymous, app-key-bound voter key (YRM-45): the raw session id or user public id is never stored.
     */
    public function voterKey(string $identity): string
    {
        return hash_hmac('sha256', $identity, config()->string('app.key'));
    }

    /**
     * Deletes vote rows older than the retention window (YRM-45a); the aggregate counters on the question stay.
     */
    public function pruneVotes(int $days): int
    {
        return DB::table('product_question_votes')->where('created_at', '<', now()->subDays($days))->delete();
    }

    /**
     * Published questions, the most helpful first, then the newest (YRM-46).
     *
     * @return list<array{id: string, question: string, answer: string, author: string, date: string, asked: string, locale: string, helpful: int, unhelpful: int, edited: bool}>
     */
    public function published(int $productId, int $limit = 20): array
    {
        // Read by the product page, its markdown mirror check and the mirror key: once per request.
        return $this->memo->remember('product-questions:'.$productId.':'.$limit, fn (): array => $this->readPublished($productId, $limit));
    }

    /**
     * @return list<array{id: string, question: string, answer: string, author: string, date: string, asked: string, locale: string, helpful: int, unhelpful: int, edited: bool}>
     */
    private function readPublished(int $productId, int $limit): array
    {
        return array_values(DB::table('product_questions')->where('product_id', $productId)->where('status', ProductQuestionStatus::Published->value)
            ->orderByDesc('helpful_count')->orderByDesc('id')->limit($limit)->get()
            ->map(static fn (object $row): array => ['id' => (string) $row->public_id, 'helpful' => (int) $row->helpful_count, 'unhelpful' => (int) $row->unhelpful_count, 'question' => (string) ContactDetailMask::apply((string) $row->question), 'answer' => (string) $row->answer, 'author' => (string) $row->asker_display_name, 'date' => substr((string) $row->answered_at, 0, 10), 'asked' => substr((string) $row->created_at, 0, 10), 'locale' => (string) $row->locale, 'edited' => $row->redacted_at !== null])->all());
    }

    /**
     * Average hours between a question and its first answer over the questions answered in the last `$days` days (YRM-44).
     *
     * @return float|null null when nothing was answered in the window
     */
    public function averageAnswerHours(int $days): ?float
    {
        $seconds = [];

        foreach (DB::table('product_questions')->whereNotNull('answered_at')->where('answered_at', '>=', now()->subDays($days))->get(['created_at', 'answered_at']) as $row) {
            $seconds[] = max(0, Carbon::parse((string) $row->answered_at)->getTimestamp() - Carbon::parse((string) $row->created_at)->getTimestamp());
        }

        return $seconds === [] ? null : round(array_sum($seconds) / count($seconds) / 3600, 1);
    }

    /**
     * @param  list<ProductQuestionStatus>  $from
     * @param  array<string, mixed>  $extra
     * @param  array<string, string>  $context  more facts for the audit record
     * @return ProductQuestionStatus the state the question was in
     */
    private function move(string $publicId, array $from, ProductQuestionStatus $to, int $actorId, array $extra, array $context = []): ProductQuestionStatus
    {
        return DB::transaction(function () use ($publicId, $from, $to, $actorId, $extra, $context): ProductQuestionStatus {
            $row = DB::table('product_questions')->where('public_id', $publicId)->lockForUpdate()->firstOrFail();
            $current = ProductQuestionStatus::from((string) $row->status);

            if (! in_array($current, $from, true)) {
                throw QuestionException::notAllowed($current->value, $to->value);
            }

            DB::table('product_questions')->where('id', $row->id)->update(['status' => $to->value, 'updated_at' => now()] + $extra);
            $this->audit->record('product_question', 'moderated', 'Product question moderated', ['question' => $publicId, 'from' => $current->value, 'to' => $to->value, 'actor' => $actorId] + $context, causer: User::query()->find($actorId));
            $this->cache->pagesChanged();

            return $current;
        });
    }
}
