<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Enums\ModerationStatus;
use App\Enums\OrderStatus;
use App\Enums\ReviewSort;
use App\Exceptions\Reviews\ReviewException;
use App\Models\Order;
use App\Services\Audit\AuditLogger;
use App\Services\Cache\FailSoftCache;
use App\Services\Cache\RequestMemo;
use App\Settings\ReviewSettings;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Verified product reviews (docs/03-domain/reviews-qa.md): written for one delivered order line, pending until a
 * moderator decides, public only when approved. A review may be a rating alone (YRM-08). Moderation never looks at the
 * rating (YRM-17); every decision is audited (YRM-20) and forgets the caches the product is shown from (YRM-24).
 */
final readonly class ReviewService
{
    public const array REJECT_REASONS = ['personal_data', 'offensive', 'off_topic', 'spam'];

    /** The title column holds this many characters; the setting can only lower it. */
    private const int TITLE_COLUMN = 150;

    public function __construct(private ReviewSettings $settings, private AuditLogger $audit, private ReviewCache $cache, private RequestMemo $memo) {}

    public function titleMaxChars(): int
    {
        return min($this->settings->title_max_chars ?? config()->integer('reviews.title_max_chars'), self::TITLE_COLUMN);
    }

    public function bodyMaxChars(): int
    {
        return $this->settings->body_max_chars ?? config()->integer('reviews.body_max_chars');
    }

    /**
     * @return string public id of the new (pending) review
     *
     * @throws ReviewException
     */
    public function submit(Order $order, int $orderItemId, int $rating, ?string $title, ?string $body, bool $anonymous, ?int $userId, string $locale): string
    {
        if (! in_array($order->status->value, OrderStatus::receivedValues(), true)) {
            throw ReviewException::notDelivered();
        }

        $item = DB::table('order_items')->where('order_id', $order->id)->where('id', $orderItemId)->first();

        if ($item === null || $item->product_id === null) {
            throw ReviewException::notYourLine();
        }

        if (DB::table('reviews')->where('order_item_id', $orderItemId)->exists()) {
            throw ReviewException::alreadyReviewed();
        }

        if (! array_key_exists($orderItemId, $this->reviewableLines($order->id))) {
            // A twin request may have stored its review between the check above and this one: that line is reviewed, not foreign.
            throw $this->missingLine($orderItemId);
        }

        if ($rating < 1 || $rating > 5) {
            throw ReviewException::invalidRating();
        }

        $title = $title === null || trim($title) === '' ? null : trim($title);
        $body = $body === null || trim($body) === '' ? null : trim($body);

        if ($title !== null && mb_strlen($title) > $this->titleMaxChars()) {
            throw ReviewException::badLength('title');
        }

        if ($body !== null && (($this->settings->body_min_chars !== null && mb_strlen($body) < $this->settings->body_min_chars) || mb_strlen($body) > $this->bodyMaxChars())) {
            throw ReviewException::badLength('body');
        }

        $publicId = Str::upper((string) Str::ulid());

        try {
            DB::table('reviews')->insert([
                'public_id' => $publicId, 'product_id' => $item->product_id, 'order_id' => $order->id, 'order_item_id' => $orderItemId, 'user_id' => $userId,
                'locale' => $locale, 'rating' => $rating, 'title' => $title, 'body' => $body, 'author_display_name' => $this->displayName($order, $anonymous, $locale),
                'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            // A double click passed the check above twice; the unique key kept the first.
            throw ReviewException::alreadyReviewed();
        }

        app(LowRatingAlert::class)->raise('product', $rating);

        return $publicId;
    }

    /**
     * Why a line cannot be reviewed now: reviewed in the meantime by a twin request, or not the buyer's to review.
     */
    private function missingLine(int $orderItemId): ReviewException
    {
        return DB::table('reviews')->where('order_item_id', $orderItemId)->exists() ? ReviewException::alreadyReviewed() : ReviewException::notYourLine();
    }

    /**
     * @param  string|null  $reason  one of REJECT_REASONS for a rejection, the moderator's own words for hiding (YRM-16, YRM-20)
     *
     * @throws ReviewException
     */
    public function moderate(string $publicId, string $action, ?string $reason, int $actorId): void
    {
        [$from, $to] = ModerationMoves::MOVES[$action] ?? throw ReviewException::notAllowed('?', $action);
        $reason = ModerationMoves::reason($action, $reason);

        DB::transaction(function () use ($publicId, $action, $reason, $actorId, $from, $to): void {
            $review = DB::table('reviews')->where('public_id', $publicId)->lockForUpdate()->firstOrFail();

            if (! in_array($review->status, $from, true)) {
                throw ReviewException::notAllowed((string) $review->status, $to);
            }

            DB::table('reviews')->where('id', $review->id)->update([
                'status' => $to, 'reject_reason' => $action === 'reject' ? $reason : null, 'hide_reason' => $action === 'hide' ? $reason : null,
                'moderated_by_user_id' => $actorId, 'moderated_at' => now(), 'updated_at' => now(),
            ]);
            $this->audit->record('review', 'moderated', 'Review moderated', ['review' => $publicId, 'from' => $review->status, 'to' => $to, 'reason' => $reason]);
            $this->cache->productChanged((int) $review->product_id);
        });
    }

    /**
     * A public answer under the shop's name; the author is told when the answer is new or changed (YRM-18).
     *
     * @throws ReviewException
     */
    public function reply(string $publicId, string $body, int $actorId): void
    {
        $review = DB::table('reviews')->where('public_id', $publicId)->firstOrFail();

        if ($review->status !== ModerationStatus::Approved->value) {
            throw ReviewException::replyNotAllowed();
        }

        $body = trim($body);
        DB::table('reviews')->where('id', $review->id)->update(['admin_reply' => $body, 'admin_replied_at' => now(), 'updated_at' => now()]);
        $this->audit->record('review', 'replied', 'Review answered', ['review' => $publicId, 'actor' => $actorId]);
        $this->cache->productChanged((int) $review->product_id);

        if ($body !== $review->admin_reply) {
            app(ReviewReplyNotifier::class)->send((int) $review->id);
        }
    }

    /**
     * @return array{count: int, average: string, distribution: array<int, int>}|null null without approved reviews (SD-17)
     */
    public function summary(int $productId): ?array
    {
        // An empty array stands for "no approved review": the cache does not keep a null.
        $summary = app(FailSoftCache::class)->remember(ReviewCache::summaryKey($productId), config()->integer('reviews.summary_cache_seconds'), fn (): array => $this->compute($productId));

        return $summary === [] ? null : $summary;
    }

    /**
     * @return array{count: int, average: string, distribution: array<int, int>}|array{}
     */
    private function compute(int $productId): array
    {
        $perRating = DB::table('reviews')->where('product_id', $productId)->where('status', 'approved')->selectRaw('rating, COUNT(*) AS review_count')->groupBy('rating')->pluck('review_count', 'rating');

        if ($perRating->isEmpty()) {
            return [];
        }

        $distribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        $sum = 0;

        foreach ($perRating as $rating => $howMany) {
            $distribution[(int) $rating] = (int) $howMany;
            $sum += (int) $rating * (int) $howMany;
        }

        $count = array_sum($distribution);

        return ['count' => $count, 'average' => RatingAverage::decimal($sum, $count), 'distribution' => $distribution];
    }

    /**
     * Approved reviews, those written in the page's language first (YRM-26), then in the chosen order (YRM-21); stars narrows them
     * to one rating (the star filter of the review summary).
     *
     * @return list<array{id: string, rating: int, title: string|null, body: string|null, author: string, date: string, reply: string|null, photos: list<string>, locale: string, choices: list<string>, edited: bool}>
     */
    public function approved(int $productId, string $locale, ?int $limit = null, bool $photosOnly = false, ReviewSort $sort = ReviewSort::Newest, ?int $stars = null): array
    {
        $limit ??= config()->integer('reviews.page_size');

        // The product page reads its first page twice (markup and list); the second read costs nothing.
        return $this->memo->remember(implode(':', ['reviews', $productId, $locale, $limit, (int) $photosOnly, $sort->value, (int) $stars]), fn (): array => $this->readApproved($productId, $locale, $limit, $photosOnly, $sort, $stars));
    }

    /**
     * @return list<array{id: string, rating: int, title: string|null, body: string|null, author: string, date: string, reply: string|null, photos: list<string>, locale: string, choices: list<string>, edited: bool}>
     */
    private function readApproved(int $productId, string $locale, int $limit, bool $photosOnly, ReviewSort $sort, ?int $stars): array
    {
        $query = $this->approvedQuery($productId, $photosOnly, $stars)->orderByRaw('CASE WHEN locale = ? THEN 0 ELSE 1 END', [$locale]);

        match ($sort) {
            ReviewSort::Highest => $query->orderByDesc('rating'),
            ReviewSort::Lowest => $query->orderBy('rating'),
            ReviewSort::WithPhotos => $query->orderByRaw('CASE WHEN EXISTS (SELECT 1 FROM review_photos WHERE review_photos.review_id = reviews.id) THEN 0 ELSE 1 END'),
            ReviewSort::Newest => $query,
        };

        $reviews = $query->orderByDesc('id')->limit($limit)->get();
        $photos = [];

        foreach ($reviews->isEmpty() ? [] : DB::table('review_photos')->whereIn('review_id', $reviews->pluck('id'))->orderBy('position')->get(['review_id', 'file_name']) as $photo) {
            $photos[(int) $photo->review_id][] = (string) $photo->file_name;
        }

        $choices = app(ReviewLineSummary::class)->for(array_values($reviews->pluck('order_item_id')->map(intval(...))->all()), $locale);

        return array_values($reviews
            ->map(static fn (object $review): array => [
                'id' => (string) $review->public_id,
                'rating' => (int) $review->rating, 'title' => is_string($review->title) ? ContactDetailMask::apply($review->title) : null, 'body' => is_string($review->body) && $review->body !== '' ? ContactDetailMask::apply($review->body) : null, 'author' => (string) $review->author_display_name,
                'date' => (string) $review->created_at, 'reply' => is_string($review->admin_reply) ? $review->admin_reply : null,
                'photos' => $photos[(int) $review->id] ?? [], 'locale' => (string) $review->locale, 'choices' => $choices[(int) $review->order_item_id] ?? [],
                'edited' => $review->redacted_at !== null,
            ])->all());
    }

    public function approvedCount(int $productId, bool $photosOnly = false, ?int $stars = null): int
    {
        return match (true) {
            $stars !== null => $this->summary($productId)['distribution'][$stars] ?? 0,
            $photosOnly => $this->withPhotosCount($productId),
            default => $this->summary($productId)['count'] ?? 0,
        };
    }

    /**
     * How many approved reviews of the product carry at least one photo (the count the photo filter shows, YRM-21).
     */
    public function withPhotosCount(int $productId): int
    {
        return $this->memo->remember('reviews-with-photos:'.$productId, fn (): int => $this->approvedQuery($productId, true)->count());
    }

    private function approvedQuery(int $productId, bool $photosOnly, ?int $stars = null): Builder
    {
        $query = DB::table('reviews')->where('product_id', $productId)->where('status', 'approved')->when($stars !== null, static fn (Builder $query): Builder => $query->where('rating', $stars));

        if ($photosOnly) {
            $query->whereExists(static fn (Builder $photos) => $photos->select(DB::raw(1))->from('review_photos')->whereColumn('review_photos.review_id', 'reviews.id'));
        }

        return $query;
    }

    private function displayName(Order $order, bool $anonymous, string $locale): string
    {
        if ($anonymous) {
            return (string) __('reviews.anonymous', [], $locale);
        }

        $contact = DB::table('order_contacts')->where('order_id', $order->id)->first();
        $first = trim((string) ($contact->first_name ?? ''));
        $last = trim((string) ($contact->last_name ?? ''));

        if ($first === '') {
            return (string) __('reviews.anonymous', [], $locale);
        }

        return $last === '' ? $first : $first.' '.mb_substr($last, 0, 1).'.';
    }

    /**
     * The lines of an order that can still be reviewed: a real product, no review yet and not returned and refunded in full (C-009), in line order.
     *
     * @return array<int, string> order item id => product title as ordered
     */
    public function reviewableLines(int $orderId): array
    {
        return RefundedLines::except(DB::table('order_items as i')->where('i.order_id', $orderId)->whereNotNull('i.product_id'))
            ->whereNotExists(static fn ($query) => $query->select(DB::raw(1))->from('reviews')->whereColumn('reviews.order_item_id', 'i.id'))
            ->orderBy('i.line_no')->get(['i.id', 'i.product_title_snapshot'])
            ->mapWithKeys(static fn (object $line): array => [(int) $line->id => (string) $line->product_title_snapshot])->all();
    }
}
