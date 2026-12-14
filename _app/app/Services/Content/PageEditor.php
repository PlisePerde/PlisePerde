<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Contracts\ContentDocumentKeeper;
use App\Enums\PublicationStatus;
use App\Exceptions\Content\PageException;
use App\Exceptions\Routing\ReservedSlugException;
use App\Models\Page;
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
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Saves a CMS page with its texts and addresses in one transaction (SCN-01, SCN-02). The slug of a language changes only when
 * the editor changes it; a page is published only when a language is ready and has an address.
 */
final readonly class PageEditor
{
    public const array KINDS = ['standard', 'guide', 'faq', 'comparison', 'landing'];

    /** @var list<string> kinds that show their author and dates (AI-29) */
    public const array BYLINE_KINDS = ['guide', 'comparison'];

    public function __construct(private SlugRegistry $slugs, private Locales $locales, private AuditLogger $audit, private TranslationReview $review, private MediaUsage $usage, private ContentRevisions $revisions, private ContentDocumentKeeper $documents, private ReviewedStamp $stamp = new ReviewedStamp) {}

    /**
     * @param  array<string, mixed>  $data  kind (create only), status, publish_at (drafts only) and translations[locale] = title, summary, slug, is_ready, blocks
     *
     * @throws PageException
     */
    public function save(?Page $page, array $data, User $actor, ?string $seen = null, string $origin = ContentRevisions::SAVE): Page
    {
        $saved = DB::transaction(function () use ($page, $data, $actor, $seen, $origin): Page {
            if ($page instanceof Page && $seen !== null) {
                // The row is locked first, so two saves compare one after the other.
                Page::query()->whereKey($page->id)->lockForUpdate()->first();

                if ($seen !== app(ContentStamp::class)->of($page)) {
                    throw PageException::changedElsewhere();
                }
            }

            $translations = $this->filled((array) ($data['translations'] ?? []));
            $status = PublicationStatus::from((string) ($data['status'] ?? PublicationStatus::Draft->value))->value;

            $publishAt = PublicationSchedule::of($status, $data['publish_at'] ?? null);

            if (($status === PublicationStatus::Published->value || $publishAt instanceof CarbonInterface) && ! array_filter($translations, static fn (array $row): bool => (bool) ($row['is_ready'] ?? false))) {
                throw PageException::nothingReady();
            }

            // The first publication stamps the date in the same write, because the table refuses a published page without one.
            $publishedAt = $page->published_at ?? ($status === PublicationStatus::Published->value ? now() : null);

            $template = in_array($data['template_key'] ?? null, Page::TEMPLATES, true) ? (string) $data['template_key'] : ($page->template_key ?? Page::TEMPLATE_DEFAULT);

            if ($page instanceof Page) {
                $this->revisions->baseline($page);
                foreach ($this->cover($data) as $column => $value) {
                    $page->setAttribute($column, $value);
                }

                $page->update(['status' => $status, 'published_at' => $publishedAt, 'publish_at' => $publishAt, 'template_key' => $template]);
            } else {
                $kind = (string) ($data['kind'] ?? 'standard');
                $page = new Page(['kind' => in_array($kind, [...self::KINDS, Page::KIND_SYSTEM, Page::KIND_COMPARISON_ITEM, Page::KIND_SERVICE_REGION, Page::KIND_USAGE_AREA, Page::KIND_SERVICE_OFFERING, Page::KIND_BRAND, Page::KIND_MOUNTING, Page::KIND_CATALOG, Page::KIND_BLOG_CATEGORY], true) ? $kind : 'standard', 'status' => $status, 'published_at' => $publishedAt, 'publish_at' => $publishAt, 'author_user_id' => $actor->id, 'template_key' => $template] + $this->cover($data));
                $page->save();
            }

            foreach ($translations as $locale => $row) {
                $this->saveTranslation($page, $locale, $row);
            }

            $this->usage->sync($page, 'cover', $page->cover_media_id === null ? [] : [(int) $page->cover_media_id]);

            $this->removeEmptied($page, (array) ($data['translations'] ?? []));
            // The texts above are written with the query builder, which fires no model event: the cached pages and mirrors are orphaned here.
            app(CacheVersions::class)->bumpContentAfterCommit();
            $this->revisions->record($page, $origin, $actor);

            return $page;
        });

        $this->audit->record('content', 'page_saved', 'Page saved', ['page' => $saved->public_id, 'status' => $saved->status->value], $saved, $actor);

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
    private function removeEmptied(Page $page, array $translations): void
    {
        foreach (app(EmptiedLanguages::class)->among($translations) as $locale) {
            $existing = DB::table('page_translations')->where('page_id', $page->id)->where('locale', $locale);

            if (! $existing->exists()) {
                continue;
            }

            if ($locale === $this->locales->default()->code) {
                throw PageException::titleRequired($locale);
            }

            $existing->delete();
            $this->usage->sync($page, 'blocks.'.$locale, []);
            $this->slugs->release($page, $locale);
        }
    }

    /**
     * The card picture a comparison page names (a library file, or none); a save that does not mention it keeps the stored one.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, int|null>
     */
    private function cover(array $data): array
    {
        if (! array_key_exists('cover_media_id', $data)) {
            return [];
        }

        return ['cover_media_id' => is_numeric($data['cover_media_id']) && (int) $data['cover_media_id'] > 0 ? (int) $data['cover_media_id'] : null];
    }

    private function plain(mixed $value): ?string
    {
        $text = TextOnly::of($value);

        return $text === '' ? null : $text;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function saveTranslation(Page $page, string $locale, array $row): void
    {
        $title = TextOnly::of($row['title']);
        $slug = trim((string) ($row['slug'] ?? ''));
        $ready = (bool) ($row['is_ready'] ?? false);

        // A ready language without an address takes it from its title, like a product; only a nameless one has nothing to derive it from.
        if ($ready && $slug === '' && $title === '' && $this->slugs->slugOf($page, $locale) === null) {
            throw PageException::slugRequired($locale);
        }

        try {
            $document = PageBlocks::document((array) ($row['blocks'] ?? []));
        } catch (InvalidArgumentException) {
            throw PageException::tooLarge($locale);
        }

        $values = ['title' => $title, 'summary' => $this->plain($row['summary'] ?? null), 'content_blocks' => json_encode($document, JSON_THROW_ON_ERROR), 'content_version' => PageBlocks::VERSION, 'is_ready' => $ready, 'updated_at' => now()];
        $existing = DB::table('page_translations')->where('page_id', $page->id)->where('locale', $locale);

        $previous = $existing->first();

        if ($previous !== null) {
            $values['content_blocks'] = $this->documents->keepUnchanged((string) $previous->content_blocks, $document);
            $document = json_decode($values['content_blocks'], true, flags: JSON_THROW_ON_ERROR);
        }
        // A save that does not name the box (restoring an older version) keeps the stored review state.
        $reviewed = (bool) ($row['reviewed'] ?? ($previous !== null && $previous->reviewed_at !== null));

        if ($previous !== null) {
            $changed = ! JsonDocument::sameText((string) $previous->content_blocks, (string) $values['content_blocks']) || (string) $previous->title !== $title || (string) $previous->summary !== (string) $values['summary'];
            $existing->update($values + ['reviewed_at' => $this->stamp->next($previous->reviewed_at, $reviewed, $changed)]);

            if ($changed) {
                $this->review->track('page_translations', 'page_id', $page->id, $locale);
            }
        } else {
            DB::table('page_translations')->insert($values + ['page_id' => $page->id, 'locale' => $locale, 'reviewed_at' => $this->stamp->next(null, $reviewed, false), 'created_at' => now()]);
        }

        $this->usage->sync($page, 'blocks.'.$locale, RichBlocks::mediaIds($document['blocks']));

        if ($slug !== '' || $this->slugs->slugOf($page, $locale) === null) {
            try {
                $this->slugs->assign($page, $locale, $title, $slug === '' ? null : $slug);
            } catch (ReservedSlugException|InvalidArgumentException) {
                throw PageException::slugRefused($locale);
            }
        }
    }
}
