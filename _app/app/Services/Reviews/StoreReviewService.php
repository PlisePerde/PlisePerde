<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Enums\ModerationStatus;
use App\Enums\OrderStatus;
use App\Exceptions\Reviews\ReviewException;
use App\Models\Order;
use App\Services\Audit\AuditLogger;
use App\Services\Cache\FailSoftCache;
use App\Services\Services\FittedOrder;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Store reviews: one per delivered order, pending until a moderator approves (YRM-30, YRM-31). They are shown on the site
 * and never feed any schema.org markup (YRM-33), so this service has no markup output at all.
 */
final readonly class StoreReviewService
{
    /** The sources the trust line counts besides the reviews written on this site: copied from the shop's map listing, or written by its owner. */
    private const array LISTED_SOURCES = ['google_maps', 'owner'];

    public function __construct(private AuditLogger $audit, private ReviewCache $cache, private FittedOrder $fitted) {}

    /**
     * Whether the order can still be given a store review: received and not reviewed yet.
     */
    public function isOpenFor(int $orderId): bool
    {
        return Order::query()->whereKey($orderId)->whereIn('status', OrderStatus::receivedValues())->exists() && ! $this->hasReview($orderId);
    }

    public function hasReview(int $orderId): bool
    {
        return DB::table('store_reviews')->where('order_id', $orderId)->exists();
    }

    public function orderOf(int $orderId): Order
    {
        return Order::query()->findOrFail($orderId);
    }

    /**
     * @param  array{delivery?: int|null, communication?: int|null, installation?: int|null}  $parts
     *
     * @throws ReviewException
     */
    public function submit(Order $order, int $rating, array $parts, ?string $body, bool $anonymous, ?int $userId, string $locale): string
    {
        if (! in_array($order->status->value, OrderStatus::receivedValues(), true)) {
            throw ReviewException::notDelivered();
        }

        if ($this->hasReview($order->id)) {
            throw ReviewException::alreadyReviewed();
        }

        foreach ([$rating, ...array_values(array_filter($parts, static fn (?int $part): bool => $part !== null))] as $value) {
            if ($value < 1 || $value > 5) {
                throw ReviewException::invalidRating();
            }
        }

        // Installation is only rated for an order the shop's team fitted (YRM-30).
        if (($parts['installation'] ?? null) !== null && ! $this->fitted->is($order->id)) {
            $parts['installation'] = null;
        }

        $body = $body === null || trim($body) === '' ? null : trim($body);

        if ($body !== null && mb_strlen($body) > config()->integer('reviews.store_review_body_max_chars')) {
            throw ReviewException::badLength('body');
        }

        $publicId = Str::upper((string) Str::ulid());
        $contact = DB::table('order_contacts')->where('order_id', $order->id)->first();
        $first = trim((string) ($contact->first_name ?? ''));
        $last = trim((string) ($contact->last_name ?? ''));
        $name = $anonymous || $first === '' ? (string) __('reviews.anonymous', [], $locale) : ($last === '' ? $first : $first.' '.mb_substr($last, 0, 1).'.');

        try {
            DB::table('store_reviews')->insert([
                'public_id' => $publicId, 'order_id' => $order->id, 'user_id' => $userId, 'locale' => $locale, 'rating' => $rating,
                'delivery_rating' => $parts['delivery'] ?? null, 'communication_rating' => $parts['communication'] ?? null, 'installation_rating' => $parts['installation'] ?? null,
                'body' => $body, 'author_display_name' => $name, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ReviewException::alreadyReviewed();
        }

        app(LowRatingAlert::class)->raise('store', $rating);

        return $publicId;
    }

    /**
     * @param  string|null  $reason  one of ReviewService::REJECT_REASONS for a rejection, the moderator's words for hiding
     *
     * @throws ReviewException
     */
    public function moderate(string $publicId, string $action, int $actorId, ?string $reason = null): void
    {
        [$from, $to] = ModerationMoves::MOVES[$action] ?? throw ReviewException::notAllowed('?', $action);
        $reason = ModerationMoves::reason($action, $reason);

        DB::transaction(function () use ($publicId, $action, $from, $to, $actorId, $reason): void {
            $review = DB::table('store_reviews')->where('public_id', $publicId)->lockForUpdate()->firstOrFail();

            if (! in_array($review->status, $from, true)) {
                throw ReviewException::notAllowed((string) $review->status, $to);
            }

            DB::table('store_reviews')->where('id', $review->id)->update([
                'status' => $to, 'reject_reason' => $action === 'reject' ? $reason : null, 'hide_reason' => $action === 'hide' ? $reason : null,
                'moderated_by_user_id' => $actorId, 'moderated_at' => now(), 'updated_at' => now(),
            ]);
            $this->audit->record('store_review', 'moderated', 'Store review moderated', ['review' => $publicId, 'from' => $review->status, 'to' => $to, 'reason' => $reason]);
            $this->cache->pagesChanged();
        });
    }

    /**
     * The shop's public answer to an approved store review; the words are not copied into the audit log. The author is told
     * when the answer is new or reworded.
     */
    public function reply(string $publicId, string $body, int $actorId): void
    {
        // Read under a lock instead of counting changed rows: MySQL reports none when the same words are saved again.
        $previous = DB::transaction(static function () use ($publicId, $body): ?string {
            $review = DB::table('store_reviews')->where('public_id', $publicId)->where('status', ModerationStatus::Approved->value)->lockForUpdate()->first(['id', 'admin_reply'])
                ?? throw ReviewException::replyNotAllowed();

            DB::table('store_reviews')->where('id', $review->id)->update(['admin_reply' => trim($body), 'updated_at' => now()]);

            return $review->admin_reply === null ? null : (string) $review->admin_reply;
        });

        $this->audit->record('store_review', 'replied', 'Store review answered', ['review' => $publicId, 'actor' => $actorId]);
        $this->cache->pagesChanged();

        if ($previous !== trim($body)) {
            app(StoreReviewReplyNotifier::class)->send($publicId);
        }
    }

    /**
     * The rating the pages show: every approved review, whether written here, copied from the shop's Google profile or
     * left by the shop's owner under that label.
     *
     * @return array{count: int, average: string}|null
     */
    public function summary(): ?array
    {
        // The trust line shows on most pages; an empty array stands for "no approved store review".
        $summary = app(FailSoftCache::class)->remember(ReviewCache::STORE_SUMMARY_KEY, config()->integer('reviews.summary_cache_seconds'), fn (): array => $this->compute(self::LISTED_SOURCES));

        return $summary === [] ? null : $summary;
    }

    /**
     * The rating the structured data states: only reviews customers left on this site, since search engines take no
     * reviews copied from elsewhere and none by the shop itself there.
     *
     * @return array{count: int, average: string}|null
     */
    public function markupSummary(): ?array
    {
        $summary = app(FailSoftCache::class)->remember(ReviewCache::STORE_MARKUP_SUMMARY_KEY, config()->integer('reviews.summary_cache_seconds'), fn (): array => $this->compute([]));

        return $summary === [] ? null : $summary;
    }

    /**
     * How many approved store reviews the list holds.
     */
    public function listedCount(): int
    {
        return DB::table('store_reviews')->where('status', 'approved')->count();
    }

    /**
     * The approved reviews written on this site and those copied from the given sources.
     *
     * @param  list<string>  $sources
     */
    private function counted(array $sources): Builder
    {
        return DB::table('store_reviews')->where('status', 'approved')
            ->where(static fn ($query) => $query->whereNull('source')->when($sources !== [], static fn ($query) => $query->orWhereIn('source', $sources)));
    }

    /**
     * @param  list<string>  $sources  the sources counted besides the reviews written on this site
     * @return array{count: int, average: string}|array{}
     */
    private function compute(array $sources): array
    {
        $total = $this->counted($sources)->selectRaw('COUNT(*) AS review_count, SUM(rating) AS rating_sum')->first();
        $count = (int) ($total->review_count ?? 0);

        if ($total === null || $count === 0) {
            return [];
        }

        return ['count' => $count, 'average' => RatingAverage::decimal((int) $total->rating_sum, $count)];
    }

    /**
     * @return list<array{rating: int, body: string|null, author: string, date: string, locale: string, reply: string|null, edited: bool, source: string|null}>
     */
    public function latest(int $limit = 3, ?string $firstLocale = null): array
    {
        return array_values(DB::table('store_reviews')->where('status', 'approved')
            ->when($firstLocale !== null, static fn ($query) => $query->orderByRaw('CASE WHEN locale = ? THEN 0 ELSE 1 END', [$firstLocale]))
            ->orderByDesc('id')->limit($limit)->get()
            ->map(static fn (object $row): array => ['rating' => (int) $row->rating, 'body' => is_string($row->body) ? ContactDetailMask::apply($row->body) : null, 'author' => (string) $row->author_display_name, 'date' => (string) $row->created_at, 'locale' => (string) $row->locale, 'reply' => is_string($row->admin_reply) && $row->admin_reply !== '' ? $row->admin_reply : null, 'edited' => $row->redacted_at !== null, 'source' => is_string($row->source) && $row->source !== '' ? $row->source : null])->all());
    }
}
