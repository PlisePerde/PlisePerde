<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Contracts\ContentDocumentKeeper;
use App\Enums\PublicationStatus;
use App\Exceptions\Content\PageException;
use App\Exceptions\Routing\ReservedSlugException;
use App\Models\Post;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Cache\CacheVersions;
use App\Services\Content\Revisions\ContentRevisions;
use App\Services\Database\JsonDocument;
use App\Services\Localization\Locales;
use App\Services\Localization\TranslationReview;
use App\Services\Media\MediaUsage;
use App\Services\Routing\SlugRegistry;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Saves a blog post with its texts and addresses in one transaction. The first publication stamps `published_at`, an edit
 * marked as a significant change stamps `content_updated_at` (shown as "updated" on the post), and the reading time is counted
 * from the blocks.
 */
final readonly class PostEditor
{
    public function __construct(private SlugRegistry $slugs, private Locales $locales, private AuditLogger $audit, private TranslationReview $review, private MediaUsage $usage, private AuthorProfiles $authors, private ContentRevisions $revisions, private ContentDocumentKeeper $documents, private ReviewedStamp $stamp = new ReviewedStamp) {}

    /**
     * @param  array<string, mixed>  $data  status, publish_at (drafts only), published_at, author_user_id, is_cornerstone, significant_change, category_ids, primary_category_id and translations[locale] = title, excerpt, slug, is_ready, blocks
     *
     * @throws PageException
     */
    public function save(?Post $post, array $data, User $actor, ?string $seen = null, string $origin = ContentRevisions::SAVE): Post
    {
        $isNew = ! $post instanceof Post;
        $saved = DB::transaction(function () use ($post, $data, $actor, $isNew, $seen, $origin): Post {
            if ($post instanceof Post && $seen !== null) {
                // The row is locked first, so two saves compare one after the other.
                Post::query()->whereKey($post->id)->lockForUpdate()->first();

                if ($seen !== app(ContentStamp::class)->of($post)) {
                    throw PageException::changedElsewhere();
                }
            }

            $translations = $this->filled((array) ($data['translations'] ?? []));
            $status = PublicationStatus::from((string) ($data['status'] ?? PublicationStatus::Draft->value))->value;

            $publishAt = PublicationSchedule::of($status, $data['publish_at'] ?? null);

            if (($status === PublicationStatus::Published->value || $publishAt instanceof CarbonInterface) && ! array_filter($translations, static fn (array $row): bool => (bool) ($row['is_ready'] ?? false))) {
                throw PageException::nothingReady();
            }

            // The date the page shows: the one the editor gave, else the stored one, else the first publication.
            $publishedAt = filled($data['published_at'] ?? null) ? Carbon::parse((string) $data['published_at']) : ($post->published_at ?? null);
            // The shown date is never in the future: a later publication is planned with `publish_at`. Pulling it back to now
            // without a word would publish at once, so the save is refused.
            if ($publishedAt?->greaterThan(now()->addMinute()) === true) {
                throw PageException::futureDate();
            }
            $publishedAt ??= $status === PublicationStatus::Published->value ? now() : null;
            $values = ['status' => $status, 'published_at' => $publishedAt, 'publish_at' => $publishAt, 'is_cornerstone' => (bool) ($data['is_cornerstone'] ?? false)];
            $author = is_numeric($data['author_user_id'] ?? null) && array_key_exists((int) $data['author_user_id'], $this->authors->candidates()) ? (int) $data['author_user_id'] : null;

            if ($post instanceof Post) {
                $this->revisions->baseline($post);
                $post->update($values + ($author === null ? [] : ['author_user_id' => $author]));
            } else {
                $post = new Post($values + ['author_user_id' => $author ?? $actor->id]);
                $post->save();
            }

            foreach ($translations as $locale => $row) {
                $this->saveTranslation($post, $locale, $row);
            }

            $this->removeEmptied($post, (array) ($data['translations'] ?? []));

            // A save that does not name the categories (restoring an older version, an import) keeps the stored ones.
            if (array_key_exists('category_ids', $data) || array_key_exists('primary_category_id', $data)) {
                app(BlogCategoryAssignments::class)->sync($post, array_values((array) ($data['category_ids'] ?? [])), $data['primary_category_id'] ?? null);
            }

            // Only the editor's mark advances the date shown as "updated" and sent as `dateModified` (SD-51); a spelling fix does not.
            if (($data['significant_change'] ?? false) && ! $isNew && $post->published_at !== null) {
                $post->update(['content_updated_at' => now()]);
            }

            // The texts above are written with the query builder, which fires no model event: the cached pages and mirrors are orphaned here.
            app(CacheVersions::class)->bumpContentAfterCommit();
            $this->revisions->record($post, $origin, $actor);

            return $post;
        });

        $this->audit->record('content', 'post_saved', 'Post saved', ['post' => $saved->public_id, 'status' => $saved->status->value], $saved, $actor);

        return $saved;
    }

    /**
     * @param  array<string, array<string, mixed>>  $translations
     * @return array<string, array<string, mixed>>
     */
    private function filled(array $translations): array
    {
        $active = $this->locales->codes();
        $default = $this->locales->default()->code;

        // The main language is saved first, so a language saved together with its source is not sent back to review.
        if (array_key_exists($default, $translations)) {
            $translations = [$default => $translations[$default]] + $translations;
        }

        return array_filter($translations, static fn (array $row, string $locale): bool => in_array($locale, $active, true) && trim((string) ($row['title'] ?? '')) !== '', ARRAY_FILTER_USE_BOTH);
    }

    /**
     * A language whose title was cleared loses its text and its address, so nothing old stays published. The main language
     * is the source of the others and cannot be removed.
     *
     * @param  array<int|string, mixed>  $translations  as submitted
     *
     * @throws PageException
     */
    private function removeEmptied(Post $post, array $translations): void
    {
        foreach (app(EmptiedLanguages::class)->among($translations) as $locale) {
            $existing = DB::table('post_translations')->where('post_id', $post->id)->where('locale', $locale);

            if (! $existing->exists()) {
                continue;
            }

            if ($locale === $this->locales->default()->code) {
                throw PageException::titleRequired($locale);
            }

            $existing->delete();
            $this->usage->sync($post, 'blocks.'.$locale, []);
            $this->slugs->release($post, $locale);
        }
    }

    private function plain(mixed $value): ?string
    {
        $text = TextOnly::of($value);

        return $text === '' ? null : $text;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function saveTranslation(Post $post, string $locale, array $row): void
    {
        $title = TextOnly::of($row['title']);
        $slug = trim((string) ($row['slug'] ?? ''));
        $ready = (bool) ($row['is_ready'] ?? false);

        // A ready language without an address takes it from its title, like a product; only a nameless one has nothing to derive it from.
        if ($ready && $slug === '' && $title === '' && $this->slugs->slugOf($post, $locale) === null) {
            throw PageException::slugRequired($locale);
        }

        try {
            $document = PageBlocks::document((array) ($row['blocks'] ?? []));
        } catch (InvalidArgumentException) {
            throw PageException::tooLarge($locale);
        }

        $existing = DB::table('post_translations')->where('post_id', $post->id)->where('locale', $locale);
        $previous = $existing->first();
        $encoded = $this->documents->keepUnchanged($previous === null ? null : (string) $previous->content_blocks, $document);
        $document = json_decode($encoded, true, flags: JSON_THROW_ON_ERROR);
        $values = [
            'title' => $title, 'excerpt' => $this->plain($row['excerpt'] ?? null),
            'content_blocks' => $encoded, 'content_version' => PageBlocks::VERSION, 'reading_minutes' => $this->readingMinutes($document), 'is_ready' => $ready, 'updated_at' => now(),
        ];

        // A save that does not name the box (restoring an older version) keeps the stored review state.
        $reviewed = (bool) ($row['reviewed'] ?? ($previous !== null && $previous->reviewed_at !== null));

        if ($previous === null) {
            DB::table('post_translations')->insert($values + ['post_id' => $post->id, 'locale' => $locale, 'reviewed_at' => $this->stamp->next(null, $reviewed, false), 'created_at' => now()]);
        } else {
            $changed = ! JsonDocument::sameText((string) $previous->content_blocks, $encoded) || (string) $previous->title !== $title || (string) $previous->excerpt !== (string) $values['excerpt'];
            $existing->update($values + ['reviewed_at' => $this->stamp->next($previous->reviewed_at, $reviewed, $changed)]);
            // The "updated" date is the editor's decision (significant_change, SD-51); the translation review still sees every text change.
            if ($changed) {
                $this->review->track('post_translations', 'post_id', $post->id, $locale);
            }
        }

        $this->usage->sync($post, 'blocks.'.$locale, RichBlocks::mediaIds($document['blocks']));

        if ($slug !== '' || $this->slugs->slugOf($post, $locale) === null) {
            try {
                $this->slugs->assign($post, $locale, $title, $slug === '' ? null : $slug);
            } catch (ReservedSlugException|InvalidArgumentException) {
                throw PageException::slugRefused($locale);
            }
        }
    }

    /**
     * @param  array{v: int, blocks: list<array<string, mixed>>}  $document
     */
    private function readingMinutes(array $document): int
    {
        $words = 0;

        foreach ($document['blocks'] as $block) {
            $words += $this->words($this->text(array_diff_key($block, ['type' => 1, 'level' => 1, 'ordered' => 1])));
        }

        return max(1, (int) ceil($words / config()->integer('blog.words_per_minute')));
    }

    /**
     * Only the text a reader sees: the values of a block, never the names of its fields (a FAQ block's "question" and "answer" are not words).
     */
    private function text(mixed $value): string
    {
        return is_array($value) ? implode(' ', array_map($this->text(...), $value)) : (is_scalar($value) ? RichText::plain((string) $value) : '');
    }

    /**
     * Counts words in UTF-8 text, Turkish letters included (str_word_count works on bytes).
     */
    private function words(string $text): int
    {
        return preg_match_all('/[\p{L}\p{N}]+/u', $text) ?: 0;
    }
}
