<?php

declare(strict_types=1);

namespace App\Services\Content\RelatedLinks;

use App\Enums\RelatedLinkType;
use App\Services\Cache\CacheVersions;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * The related links of a page in one language (ADR-0789): the effective list the page and its Markdown mirror show, the mode the
 * editor chose (automatic, manual, off) and the writes behind both. Targets are checked live on every read, so a page that went to
 * draft, lost its translation or changed address never stays linked.
 */
final class RelatedLinkSets
{
    private static ?bool $available = null;

    public const array MODES = ['auto', 'manual', 'off'];

    public function __construct(
        private readonly RelatedLinkEngine $engine,
        private readonly RelatedLinkCandidates $candidates,
        private readonly RelatedLinkSource $sources,
        private readonly CacheVersions $versions,
    ) {}

    /**
     * The effective list, at most `internal_links.max` links; empty while a page in automatic mode has no stored suggestions yet.
     *
     * @return list<RelatedLink>
     */
    public function for(string $type, int $id, string $locale): array
    {
        if (! $this->available()) {
            return [];
        }

        // Reading never computes: a page build must stay a handful of queries (one here). Suggestions are written by `related-links:refresh`
        // (hourly and after a deploy), by saving the page in the panel and by "Yeniden Öner". A page without a mode row has nothing stored.
        $rows = DB::table('related_link_modes as m')
            ->join('related_links as l', static function (JoinClause $join): void {
                $join->on('l.source_type', '=', 'm.source_type')->on('l.source_id', '=', 'm.source_id')->on('l.locale', '=', 'm.locale')
                    ->whereRaw("l.origin = CASE WHEN m.mode = 'manual' THEN 'manual' ELSE 'auto' END");
            })
            ->where(['m.source_type' => $type, 'm.source_id' => $id, 'm.locale' => $locale])
            ->where('m.mode', '!=', 'off')
            ->orderBy('l.position')
            ->get(['l.target_type', 'l.target_id']);

        return $this->resolve(array_values($rows->map(static fn (object $row): array => ['type' => (string) data_get($row, 'target_type'), 'id' => (int) data_get($row, 'target_id')])->all()), $type, $id, $locale);
    }

    /**
     * The mode and the effective list of every given language in two queries (an edit screen shows all language tabs at once).
     *
     * @param  list<string>  $locales
     * @return array<string, array{mode: string, links: list<RelatedLink>}>
     */
    public function forLocales(string $type, int $id, array $locales): array
    {
        if (! $this->available()) {
            return array_fill_keys($locales, ['mode' => 'auto', 'links' => []]);
        }

        $modes = DB::table('related_link_modes')->where(['source_type' => $type, 'source_id' => $id])->pluck('mode', 'locale');
        $stored = DB::table('related_links')->where(['source_type' => $type, 'source_id' => $id])->orderBy('position')->get(['locale', 'origin', 'target_type', 'target_id'])->groupBy('locale');
        $result = [];

        foreach ($locales as $locale) {
            $mode = is_string($modes[$locale] ?? null) && in_array($modes[$locale], self::MODES, true) ? (string) $modes[$locale] : 'auto';
            $rows = $mode === 'off' ? [] : array_values(($stored[$locale] ?? collect())->where('origin', $mode === 'manual' ? 'manual' : 'auto')->map(static fn (object $row): array => ['type' => (string) data_get($row, 'target_type'), 'id' => (int) data_get($row, 'target_id')])->all());
            $result[$locale] = ['mode' => $mode, 'links' => $rows === [] ? [] : $this->resolve($rows, $type, $id, $locale)];
        }

        return $result;
    }

    /**
     * Whether the two tables exist. A release that reaches a server before its schema change (the live host has no shell to migrate) must
     * show pages without related links instead of failing them; the answer is read once per process.
     */
    public function available(): bool
    {
        return config()->boolean('internal_links.enabled') && (self::$available ??= Schema::hasTable('related_links') && Schema::hasTable('related_link_modes'));
    }

    public static function forgetAvailability(): void
    {
        self::$available = null;
    }

    public function mode(string $type, int $id, string $locale): string
    {
        $mode = DB::table('related_link_modes')->where(['source_type' => $type, 'source_id' => $id, 'locale' => $locale])->value('mode');

        return is_string($mode) && in_array($mode, self::MODES, true) ? $mode : 'auto';
    }

    /**
     * What the engine shows in automatic mode: the stored suggestions, or a live computation while none was stored yet.
     *
     * @return list<RelatedLink>
     */
    public function suggestions(string $type, int $id, string $locale): array
    {
        if (! $this->computed($type, $id, $locale)) {
            return $this->resolve($this->engine->choose($type, $id, $locale), $type, $id, $locale);
        }

        return $this->resolve($this->rows($type, $id, $locale, 'auto'), $type, $id, $locale);
    }

    /**
     * @param  list<array{type: string, id: int}>  $targets
     */
    public function saveManual(string $type, int $id, string $locale, string $mode, array $targets): void
    {
        $this->assertSource($type);

        if (! in_array($mode, self::MODES, true)) {
            throw new InvalidArgumentException('Unknown related link mode "'.$mode.'".');
        }

        $targets = $mode === 'manual' ? $this->validated($type, $id, $locale, $targets) : [];

        DB::transaction(function () use ($type, $id, $locale, $mode, $targets): void {
            DB::table('related_links')->where(['source_type' => $type, 'source_id' => $id, 'locale' => $locale, 'origin' => 'manual'])->delete();
            $now = Carbon::now();

            foreach ($targets as $index => $target) {
                DB::table('related_links')->updateOrInsert(
                    ['source_type' => $type, 'source_id' => $id, 'locale' => $locale, 'target_type' => $target['type'], 'target_id' => $target['id']],
                    ['position' => $index + 1, 'origin' => 'manual', 'score' => null, 'created_at' => $now, 'updated_at' => $now],
                );
            }

            $this->writeMode($type, $id, $locale, $mode, null);
        });

        if ($mode === 'auto') {
            $this->recompute($type, $id, $locale);
        }

        $this->versions->bumpAfterCommit(CacheVersions::PAGE, CacheVersions::MD);
    }

    /**
     * Recomputes the automatic suggestions of one page in one language.
     */
    public function refresh(string $type, int $id, string $locale): void
    {
        $before = $this->computed($type, $id, $locale) ? $this->rows($type, $id, $locale, 'auto') : null;
        $this->recompute($type, $id, $locale);

        if ($before !== $this->rows($type, $id, $locale, 'auto') && $this->mode($type, $id, $locale) === 'auto') {
            $this->versions->bumpAfterCommit(CacheVersions::PAGE, CacheVersions::MD);
        }
    }

    private function recompute(string $type, int $id, string $locale): void
    {
        $this->assertSource($type);

        // Suggestions are only kept while the editor leaves the page on automatic; a manual or off page keeps its own rows alone.
        if ($this->mode($type, $id, $locale) !== 'auto') {
            return;
        }

        $chosen = $this->engine->choose($type, $id, $locale);
        $hash = $this->contentHash($type, $id, $locale);

        DB::transaction(function () use ($type, $id, $locale, $chosen, $hash): void {
            DB::table('related_links')->where(['source_type' => $type, 'source_id' => $id, 'locale' => $locale, 'origin' => 'auto'])->delete();
            $now = Carbon::now();

            foreach ($chosen as $index => $item) {
                DB::table('related_links')->updateOrInsert(
                    ['source_type' => $type, 'source_id' => $id, 'locale' => $locale, 'target_type' => $item['type'], 'target_id' => $item['id']],
                    ['position' => $index + 1, 'origin' => 'auto', 'score' => $item['score'], 'created_at' => $now, 'updated_at' => $now],
                );
            }

            $this->writeMode($type, $id, $locale, $this->mode($type, $id, $locale), $hash);
        });
    }

    /**
     * Whether the stored suggestions still match the page and the pool of targets.
     */
    public function isCurrent(string $type, int $id, string $locale): bool
    {
        $stored = DB::table('related_link_modes')->where(['source_type' => $type, 'source_id' => $id, 'locale' => $locale])->value('content_hash');

        return is_string($stored) && hash_equals($stored, $this->contentHash($type, $id, $locale));
    }

    /**
     * A short fingerprint of the effective list, for cache keys that must change with it (the Markdown mirror).
     */
    public function fingerprint(string $type, int $id, string $locale): string
    {
        return hash('xxh3', $this->mode($type, $id, $locale).'|'.implode(',', array_map(static fn (RelatedLink $link): string => $link->type.$link->id.$link->url.$link->name, $this->for($type, $id, $locale))));
    }

    /**
     * Live targets of every type for an admin search, never the page itself.
     *
     * @return list<array{type: string, id: int, name: string, label: string}>
     */
    public function candidates(string $type, int $id, string $locale, string $query = ''): array
    {
        $needle = app(RelatedLinkText::class)->words($query, $locale);
        $labels = config()->array('internal_links.type_labels');
        $found = [];

        foreach ($this->candidates->all($locale) as $candidate) {
            if ($candidate['type'] === $type && $candidate['id'] === $id) {
                continue;
            }

            $haystack = implode(' ', app(RelatedLinkText::class)->words($candidate['name'].' '.$candidate['slug'], $locale));

            foreach ($needle as $word) {
                if (! str_contains($haystack, $word)) {
                    continue 2;
                }
            }

            $found[] = ['type' => $candidate['type'], 'id' => $candidate['id'], 'name' => $candidate['name'], 'label' => ($labels[$candidate['type']] ?? $candidate['type']).': '.$candidate['name']];

            if (count($found) >= config()->integer('internal_links.search_limit')) {
                break;
            }
        }

        return $found;
    }

    private function computed(string $type, int $id, string $locale): bool
    {
        return DB::table('related_link_modes')->where(['source_type' => $type, 'source_id' => $id, 'locale' => $locale])->whereNotNull('computed_at')->exists();
    }

    /**
     * @return list<array{type: string, id: int}>
     */
    private function rows(string $type, int $id, string $locale, string $origin): array
    {
        $rows = DB::table('related_links')->where(['source_type' => $type, 'source_id' => $id, 'locale' => $locale, 'origin' => $origin === 'manual' ? 'manual' : 'auto'])->orderBy('position')->get(['target_type', 'target_id']);

        return array_values($rows->map(static fn (object $row): array => ['type' => (string) $row->target_type, 'id' => (int) $row->target_id])->all());
    }

    /**
     * @param  list<array{type: string, id: int}|array{type: string, id: int, score: int}>  $targets
     * @return list<RelatedLink>
     */
    private function resolve(array $targets, string $type, int $id, string $locale): array
    {
        $links = [];
        $seen = [];

        foreach ($targets as $target) {
            $candidate = $this->candidates->find($target['type'], $target['id'], $locale);
            $key = $target['type'].':'.$target['id'];

            if ($candidate === null || isset($seen[$key]) || ($target['type'] === $type && $target['id'] === $id)) {
                continue;
            }

            $seen[$key] = true;
            $links[] = new RelatedLink($candidate['type'], $candidate['id'], $candidate['name'], $candidate['url'], $candidate['absoluteUrl']);

            if (count($links) >= config()->integer('internal_links.max')) {
                break;
            }
        }

        return $links;
    }

    /**
     * @param  list<array{type: string, id: int}>  $targets
     * @return list<array{type: string, id: int}>
     */
    private function validated(string $type, int $id, string $locale, array $targets): array
    {
        if (count($targets) > config()->integer('internal_links.max')) {
            throw new InvalidArgumentException('At most '.config()->integer('internal_links.max').' related links.');
        }

        $clean = [];
        $seen = [];

        foreach ($targets as $target) {
            $key = $target['type'].':'.$target['id'];

            if (! in_array($target['type'], RelatedLinkType::values(), true) || ($target['type'] === $type && $target['id'] === $id) || isset($seen[$key]) || $this->candidates->find($target['type'], $target['id'], $locale) === null) {
                throw new InvalidArgumentException('The related link target "'.$key.'" is not a live page in this language.');
            }

            $seen[$key] = true;
            $clean[] = ['type' => $target['type'], 'id' => $target['id']];
        }

        return $clean;
    }

    private function assertSource(string $type): void
    {
        if (! in_array($type, RelatedLinkType::values(), true)) {
            throw new InvalidArgumentException('Unknown related link source type "'.$type.'".');
        }
    }

    private function writeMode(string $type, int $id, string $locale, string $mode, ?string $hash): void
    {
        $now = Carbon::now();
        $values = ['mode' => $mode, 'updated_at' => $now];

        if ($hash !== null) {
            $values['content_hash'] = $hash;
            $values['computed_at'] = $now;
        }

        DB::table('related_link_modes')->updateOrInsert(['source_type' => $type, 'source_id' => $id, 'locale' => $locale], $values + ['created_at' => $now]);
    }

    private function contentHash(string $type, int $id, string $locale): string
    {
        $source = $this->sources->read($type, $id, $locale);

        return hash('sha1', json_encode([$source, $this->candidates->fingerprint($locale), config('internal_links')], JSON_UNESCAPED_UNICODE) ?: '');
    }
}
