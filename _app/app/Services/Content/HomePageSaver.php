<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Exceptions\Content\PageException;
use App\Models\Page;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Content\Revisions\ContentRevisions;
use App\Services\Localization\Locales;
use App\Services\Media\MediaUsage;
use App\Settings\GeneralSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Saves the blocks of the home page, the single `pages` row of kind `home` (DBC-35). The page has no address, it is always
 * published, and a language uses its blocks only when it is marked ready; otherwise the storefront shows the default layout.
 */
final readonly class HomePageSaver
{
    public const string HOME_KEY = 'home';

    public function __construct(private Locales $locales, private GeneralSettings $general, private AuditLogger $audit, private MediaUsage $usage, private HomePageRecord $home, private HomeDrafts $drafts, private ContentRevisions $revisions, private HomeBlockLinks $links) {}

    public function current(): ?Page
    {
        return $this->home->find();
    }

    /**
     * A fingerprint of everything an editor sees, to tell whether somebody else saved since.
     */
    public function version(): string
    {
        $page = $this->current();

        if (! $page instanceof Page) {
            return '';
        }

        // The digest is taken from one canonical form: the database may reorder the keys of stored JSON (DBC-44).
        $seen = [];

        foreach ($page->translations->sortBy('locale') as $translation) {
            $seen[] = [$translation->locale, (bool) $translation->is_ready, $this->sorted($translation->content_blocks)];
        }

        return hash('sha256', (string) json_encode($seen));
    }

    /**
     * @param  array<string, mixed>  $data  translations[locale] = is_ready, blocks
     * @param  string|null  $seen  the version the editor opened; null skips the comparison
     * @param  string|null  $seenDraft  the draft version the editor opened; a newer draft is not silently thrown away
     *
     * @throws PageException
     */
    public function save(array $data, User $actor, ?string $seen = null, ?string $seenDraft = null): Page
    {
        $page = DB::transaction(function () use ($data, $actor, $seen, $seenDraft): Page {
            // The home page row is locked first, so two saves compare one after the other.
            Page::query()->where('kind', Page::KIND_HOME)->lockForUpdate()->first();

            if (($seen !== null && $seen !== $this->version()) || ($seenDraft !== null && $seenDraft !== $this->drafts->version())) {
                throw PageException::changedElsewhere();
            }

            $page = $this->home->ensure($actor);
            $this->revisions->baseline($page);

            foreach ((array) ($data['translations'] ?? []) as $locale => $row) {
                if (is_string($locale) && is_array($row) && in_array($locale, $this->locales->codes(), true)) {
                    $this->saveTranslation($page, $locale, $row);
                }
            }

            $this->revisions->record($page, ContentRevisions::SAVE, $actor);
            $this->drafts->clear();

            return $page;
        });

        $this->audit->record('content', 'home_page_saved', 'Home page saved', ['page' => $page->public_id], $page, $actor);

        return $page;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function saveTranslation(Page $page, string $locale, array $row): void
    {
        try {
            $document = $this->links->canonical(HomeBlocks::document((array) ($row['blocks'] ?? [])), $locale);
        } catch (InvalidArgumentException) {
            throw PageException::tooLarge($locale);
        }

        $stored = $page->translation($locale);

        // An untouched language is not rewritten, so its dates keep saying when it really changed.
        if ($stored instanceof Model && (bool) $stored->is_ready === (bool) ($row['is_ready'] ?? false) && $this->sorted($stored->content_blocks) === $this->sorted($document)) {
            return;
        }

        $page->setTranslation($locale, ['title' => $this->general->brand_name, 'content_blocks' => $document, 'content_version' => HomeBlocks::VERSION, 'is_ready' => (bool) ($row['is_ready'] ?? false)]);
        $this->usage->sync($page, 'blocks.'.$locale, RichBlocks::mediaIds($document['blocks']));
    }

    /**
     * The same document with its keys in one order: the database may return stored JSON with its keys reordered.
     */
    private function sorted(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        ksort($value);

        return array_map($this->sorted(...), $value);
    }
}
