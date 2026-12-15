<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Services\Routing\ContentUrl;
use App\Services\Routing\StorePages;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Support\Facades\DB;

/**
 * The storefront's release notes (config/version_history.php, oldest first, the number worked out from the position): the page, its mirror and the version number in the footer all read
 * them here. A record is shown in a language only when it has a title there; a change only when it has text there (no fallback).
 *
 * @phpstan-type Link array{label: string, url: string}
 * @phpstan-type Change array{type: string, text: string, link: Link|null}
 * @phpstan-type Release array{version: string, anchor: string, released_at: CarbonImmutable, title: string, summary: string, changes: list<Change>}
 */
final readonly class VersionHistory
{
    public function __construct(private StorePages $routes, private ContentUrl $urls) {}

    private const int MAJOR_VERSION = 1;

    private const string RELEASE_FORMAT = 'Y-m-d H:i';

    /** The home page is no entry of config/store_pages.php; a change about it links with this route key. */
    private const string HOME_ROUTE = 'home';

    /**
     * @return list<Release> newest first
     */
    public function releases(string $locale): array
    {
        $types = array_map(strval(...), config()->array('version_history.types'));
        $releases = [];

        foreach ($this->records() as $position => $record) {
            $title = trim((string) ($record['title'][$locale] ?? ''));
            $moment = $this->releaseMoment((string) ($record['released_at'] ?? ''));

            if ($title === '' || ! $moment instanceof CarbonImmutable) {
                continue;
            }

            $changes = [];

            foreach ((array) ($record['changes'] ?? []) as $change) {
                $text = is_array($change) ? trim((string) ($change['text'][$locale] ?? '')) : '';
                $type = is_array($change) ? (string) ($change['type'] ?? '') : '';

                if ($text !== '' && in_array($type, $types, true)) {
                    $changes[] = ['type' => $type, 'text' => $text, 'link' => is_array($change['link'] ?? null) ? $this->link($change['link'], $locale) : null];
                }
            }

            $version = self::versionAt($position);
            $releases[] = [
                'version' => $version,
                'anchor' => 'v'.str_replace('.', '-', $version),
                'released_at' => $moment,
                'title' => $title,
                'summary' => trim((string) ($record['summary'][$locale] ?? '')),
                'changes' => $changes,
            ];
        }

        return array_reverse($releases);
    }

    /**
     * The version the footer shows: the newest record, or the deploy setting while there is none.
     */
    public function current(): string
    {
        $records = $this->records();

        return $records === [] ? trim((string) config('app.version')) : self::versionAt(count($records) - 1);
    }

    /** The first record is 1.0, the next 1.1 and so on: the number follows the position, nobody types it. */
    private static function versionAt(int $position): string
    {
        return self::MAJOR_VERSION.'.'.$position;
    }

    /**
     * The page a change is about, named with its own title in the reader's language: a page of the content by its Turkish address
     * (`['page' => 'hizmet-bolgeleri']`) or a page of the shop's own routes with the language key of its title
     * (`['route' => 'cart', 'title' => 'store.cart.title']`, the home page with `'route' => 'home'`). A page that does not exist in the language gets no link.
     *
     * @param  array<string, mixed>  $spec
     * @return Link|null
     */
    private function link(array $spec, string $locale): ?array
    {
        if (isset($spec['route'], $spec['title'])) {
            $route = (string) $spec['route'];

            return ['label' => (string) __((string) $spec['title'], [], $locale), 'url' => $route === self::HOME_ROUTE ? $this->urls->home($locale) : $this->routes->path($route, $locale)];
        }

        $pageId = DB::table('slugs')->where('locale', 'tr')->where('slug', (string) ($spec['page'] ?? ''))->value('page_id');
        $slug = $pageId === null ? null : DB::table('slugs')->where('locale', $locale)->where('page_id', $pageId)->value('slug');
        $title = $pageId === null ? null : DB::table('page_translations')->where('page_id', $pageId)->where('locale', $locale)->where('is_ready', true)->value('title');

        return is_string($slug) && is_string($title) ? ['label' => $title, 'url' => $this->urls->path($slug, $locale)] : null;
    }

    private function releaseMoment(string $value): ?CarbonImmutable
    {
        try {
            $moment = CarbonImmutable::createFromFormat(self::RELEASE_FORMAT, $value, config()->string('regional.timezone'));
        } catch (InvalidFormatException) {
            return null;
        }

        return $moment instanceof CarbonImmutable ? $moment : null;
    }

    /**
     * A release moment written for the reader's language with a regional preset (`LL` the date, `LT` the time).
     */
    public function moment(CarbonImmutable $moment, string $locale, string $preset): string
    {
        $localised = $moment->locale($locale);

        return $localised instanceof CarbonImmutable ? $localised->isoFormat($preset) : $moment->isoFormat($preset);
    }

    /** What the cached mirror of the page depends on. */
    public function fingerprint(): string
    {
        return hash('xxh3', (string) json_encode($this->records()));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function records(): array
    {
        return array_values(array_filter(config()->array('version_history.releases'), is_array(...)));
    }
}
