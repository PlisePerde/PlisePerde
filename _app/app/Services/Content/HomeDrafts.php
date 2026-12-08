<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Exceptions\Content\PageException;
use App\Models\Page;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Content\Revisions\ContentSnapshot;
use App\Services\Localization\Locales;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The unpublished home page (BN-01). Saving a draft never changes what visitors see; publishing goes through HomePageSaver,
 * which removes the draft. Two editors are kept apart by the draft version: a save from an older form is refused.
 */
final readonly class HomeDrafts
{
    public function __construct(private Locales $locales, private AuditLogger $audit, private HomePageRecord $home) {}

    /**
     * @return array{translations: array<string, array<string, mixed>>, saved_at: string, saved_by: string|null}|null
     */
    public function find(): ?array
    {
        $row = DB::table('content_drafts as d')->join('pages as p', 'p.id', '=', 'd.page_id')->leftJoin('users as u', 'u.id', '=', 'd.saved_by_user_id')
            ->where('p.kind', Page::KIND_HOME)->first(['d.content_document', 'd.updated_at', 'u.name']);

        if ($row === null) {
            return null;
        }

        $translations = (array) (json_decode((string) $row->content_document, true, 512, JSON_THROW_ON_ERROR)['translations'] ?? []);

        return ['translations' => ContentSnapshot::canonical($translations)['translations'], 'saved_at' => (string) $row->updated_at, 'saved_by' => $row->name === null ? null : (string) $row->name];
    }

    /**
     * A fingerprint of the stored draft, empty when there is none.
     */
    public function version(): string
    {
        $draft = $this->find();

        return $draft === null ? '' : hash('sha256', json_encode(ContentSnapshot::canonical($draft['translations']), JSON_THROW_ON_ERROR));
    }

    /**
     * @param  array<string, mixed>  $data  translations[locale] = is_ready, blocks
     * @param  string|null  $seen  the draft version the editor opened; null skips the comparison
     *
     * @throws PageException
     */
    public function save(array $data, User $actor, ?string $seen = null): void
    {
        $translations = [];

        foreach ((array) ($data['translations'] ?? []) as $locale => $row) {
            if (is_string($locale) && is_array($row) && in_array($locale, $this->locales->codes(), true)) {
                $translations[$locale] = ['is_ready' => (bool) ($row['is_ready'] ?? false), 'blocks' => $this->blocks($locale, (array) ($row['blocks'] ?? []))];
            }
        }

        $this->write($translations, $actor, $seen);
        $this->audit->record('content', 'home_draft_saved', 'Home page draft saved', [], $this->home->find(), $actor);
    }

    /**
     * The languages of a saved version replace the same languages of the draft (or of the published page when there is no draft).
     *
     * @param  array<string, array<string, mixed>>  $translations
     *
     * @throws PageException
     */
    public function takeOver(array $translations, User $actor, ?string $seen = null): void
    {
        $base = $this->find()['translations'] ?? [];
        $published = $this->home->find();

        if ($base === [] && $published instanceof Page) {
            foreach ($published->translations as $translation) {
                $base[(string) $translation->locale] = ['is_ready' => (bool) $translation->is_ready, 'blocks' => (array) ($translation->content_blocks['blocks'] ?? [])];
            }
        }

        $this->write(array_replace($base, $translations), $actor, $seen);
    }

    public function discard(User $actor): void
    {
        if ($this->clear() > 0) {
            $this->audit->record('content', 'home_draft_discarded', 'Home page draft discarded', [], $this->home->find(), $actor);
        }
    }

    public function clear(): int
    {
        $page = $this->home->find();

        return $page instanceof Page ? DB::table('content_drafts')->where('page_id', $page->id)->delete() : 0;
    }

    /**
     * @param  array<array-key, mixed>  $blocks
     * @return list<array<string, mixed>>
     *
     * @throws PageException
     */
    private function blocks(string $locale, array $blocks): array
    {
        try {
            return HomeBlocks::document($blocks)['blocks'];
        } catch (InvalidArgumentException) {
            throw PageException::tooLarge($locale);
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $translations
     *
     * @throws PageException
     */
    private function write(array $translations, User $actor, ?string $seen): void
    {
        DB::transaction(function () use ($translations, $actor, $seen): void {
            $page = $this->home->ensure($actor);
            // The home page row is locked first, so two saves compare one after the other.
            Page::query()->whereKey($page->id)->lockForUpdate()->first();

            if ($seen !== null && $seen !== $this->version()) {
                throw PageException::changedElsewhere();
            }

            $values = ['content_document' => json_encode(ContentSnapshot::canonical($translations), JSON_THROW_ON_ERROR), 'saved_by_user_id' => $actor->id, 'updated_at' => now()];

            if (DB::table('content_drafts')->where('page_id', $page->id)->update($values) === 0) {
                DB::table('content_drafts')->insert($values + ['page_id' => $page->id, 'created_at' => now()]);
            }
        });
    }
}
