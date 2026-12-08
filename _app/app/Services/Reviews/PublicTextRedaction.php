<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Exceptions\Questions\QuestionException;
use App\Exceptions\Reviews\RewrittenTextException;
use App\Services\Audit\AuditLogger;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Takes personal data out of published or waiting texts (YRM-41, YRM-50, ADR-0030): a moderator masks or empties the text of
 * a review, a store review or a question, and can remove a review's photos. The rating stays; the audit log records who
 * redacted which record and never the removed words. A record whose customer words changed carries `redacted_at`, and the
 * shop pages say it was edited because of personal data (AB-01).
 */
final readonly class PublicTextRedaction
{
    public function __construct(private AuditLogger $audit, private ReviewCache $cache, private ReviewPhotos $photos) {}

    public function review(string $publicId, ?string $title, ?string $body, bool $removePhotos, int $actorId): void
    {
        DB::transaction(function () use ($publicId, $title, $body, $removePhotos, $actorId): void {
            $review = DB::table('reviews')->where('public_id', $publicId)->lockForUpdate()->firstOrFail(['id', 'product_id', 'title', 'body']);
            $this->assertMasked([$review->title, $title], [$review->body, $body]);
            $changed = $removePhotos || $this->changed($review->title, $title) || $this->changed($review->body, $body);
            DB::table('reviews')->where('id', $review->id)->update(['title' => $this->clean($title), 'body' => $this->clean($body), 'updated_at' => now()] + $this->mark($changed));

            if ($removePhotos) {
                $this->photos->purge((int) $review->id);
            }

            $this->audit->record('review', 'redacted', 'Review text redacted', ['review' => $publicId, 'photos_removed' => $removePhotos, 'actor' => $actorId, 'lengths' => $this->lengths(['title' => [$review->title, $title], 'body' => [$review->body, $body]])]);
            $this->cache->productChanged((int) $review->product_id);
        });
    }

    public function storeReview(string $publicId, ?string $body, int $actorId): void
    {
        DB::transaction(function () use ($publicId, $body, $actorId): void {
            $review = DB::table('store_reviews')->where('public_id', $publicId)->lockForUpdate()->firstOrFail(['id', 'body']);
            $this->assertMasked([$review->body, $body]);
            DB::table('store_reviews')->where('id', $review->id)->update(['body' => $this->clean($body), 'updated_at' => now()] + $this->mark($this->changed($review->body, $body)));
            $this->audit->record('store_review', 'redacted', 'Store review text redacted', ['review' => $publicId, 'actor' => $actorId, 'lengths' => $this->lengths(['body' => [$review->body, $body]])]);
            $this->cache->pagesChanged();
        });
    }

    /**
     * @throws QuestionException a question keeps a text, and a published one keeps an answer
     */
    public function question(string $publicId, string $question, ?string $answer, int $actorId): void
    {
        DB::transaction(function () use ($publicId, $question, $answer, $actorId): void {
            $row = DB::table('product_questions')->where('public_id', $publicId)->lockForUpdate()->firstOrFail(['id', 'status', 'question']);
            // Only the customer's words are bound to masking; the answer is the shop's own text.
            $this->assertMasked([$row->question, $question]);
            $question = $this->clean($question) ?? throw QuestionException::emptyQuestion();
            $answer = $this->clean($answer);

            if ($answer === null && $row->status === 'published') {
                throw QuestionException::emptyAnswer();
            }

            // The mark speaks of the customer's words only; the shop may reword its own answer.
            DB::table('product_questions')->where('id', $row->id)->update(['question' => $question, 'answer' => $answer, 'updated_at' => now()] + $this->mark($this->changed($row->question, $question)));
            $this->audit->record('product_question', 'redacted', 'Product question redacted', ['question' => $publicId, 'actor' => $actorId]);
            $this->cache->pagesChanged();
        });
    }

    /**
     * @param  array{?string, ?string}  ...$pairs  original and redacted text
     *
     * @throws RewrittenTextException
     */
    private function assertMasked(array ...$pairs): void
    {
        foreach ($pairs as [$original, $redacted]) {
            if (! RedactionCheck::allows($original, $redacted)) {
                throw RewrittenTextException::create();
            }
        }
    }

    /**
     * How much each text shrank, without keeping any of the removed words.
     *
     * @param  array<string, array{?string, ?string}>  $pairs
     * @return array<string, array{before: int, after: int}>
     */
    private function lengths(array $pairs): array
    {
        return array_map(fn (array $pair): array => ['before' => mb_strlen((string) $pair[0]), 'after' => mb_strlen((string) $this->clean($pair[1]))], $pairs);
    }

    private function changed(?string $original, ?string $redacted): bool
    {
        return $this->clean($original) !== $this->clean($redacted);
    }

    /**
     * @return array{redacted_at?: CarbonInterface}
     */
    private function mark(bool $changed): array
    {
        return $changed ? ['redacted_at' => now()] : [];
    }

    private function clean(?string $text): ?string
    {
        $text = trim((string) $text);

        return $text === '' ? null : $text;
    }
}
