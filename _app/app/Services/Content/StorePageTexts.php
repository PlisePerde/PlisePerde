<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Models\StorePageText;
use App\Services\Cache\CacheVersions;
use App\Services\Localization\Locales;

/**
 * The guide below the tool of a fixed storefront page (spec 101, ADR-0838): a heading and rich text per language, shown as the folded
 * article the home page and the blog use, and read by the page's `.md` mirror. A language with an empty heading or text shows nothing.
 *
 * @phpstan-type Article array{title: string, html: string, anchors: list<array{id: string, label: string, level: int}>, minutes: int}
 */
final class StorePageTexts
{
    /** The fixed pages (`store_pages.php` keys) that carry a guide. */
    public const array PAGES = ['favorites', 'compare'];

    /** @var array<string, Article|null> */
    private array $loaded = [];

    public function __construct(private Locales $locales, private CacheVersions $versions) {}

    /**
     * What the editor has written for a page, for the form: one entry per language that has a row.
     *
     * @return array<string, array{title: string, body: string}>
     */
    public function state(string $page): array
    {
        $state = [];

        foreach (StorePageText::query()->where('page_key', $page)->get() as $row) {
            $state[$row->locale] = ['title' => (string) $row->title, 'body' => (string) $row->body];
        }

        return $state;
    }

    /**
     * Saves the languages named in the form; a language whose heading and text are both empty loses its row.
     *
     * @param  array<string, array<string, mixed>>  $byLocale  language code => field => text
     */
    public function save(string $page, array $byLocale): void
    {
        abort_unless(in_array($page, self::PAGES, true), 404);

        foreach ($this->locales->codes() as $locale) {
            if (! array_key_exists($locale, $byLocale)) {
                continue;
            }

            $title = trim((string) ($byLocale[$locale]['title'] ?? ''));
            $body = trim((string) ($byLocale[$locale]['body'] ?? ''));
            $body = blank(strip_tags($body)) ? '' : RichText::store($body);

            if ($title === '' && $body === '') {
                StorePageText::query()->where('page_key', $page)->where('locale', $locale)->delete();

                continue;
            }

            StorePageText::query()->updateOrCreate(['page_key' => $page, 'locale' => $locale], ['title' => $title === '' ? null : $title, 'body' => $body === '' ? null : $body]);
        }

        $this->loaded = [];
        $this->versions->bumpContentAfterCommit();
    }

    /**
     * The guide as the page prints it, or null when the page has none in this language.
     *
     * @return Article|null
     */
    public function article(string $page, string $locale): ?array
    {
        return $this->loaded[$page.'.'.$locale] ??= $this->read($page, $locale);
    }

    /**
     * Changes whenever the guide of the page in this language changes (the mirror's cache key, the sitemap's freshness).
     */
    public function fingerprint(string $page, string $locale): string
    {
        $article = $this->article($page, $locale);

        return $article === null ? '' : hash('xxh128', $article['title'].$article['html']);
    }

    /**
     * @return Article|null
     */
    private function read(string $page, string $locale): ?array
    {
        $row = StorePageText::query()->where('page_key', $page)->where('locale', $locale)->first();
        $title = trim((string) $row?->title);

        if ($title === '' || blank(strip_tags((string) $row?->body))) {
            return null;
        }

        return ['title' => $title, ...RichTextOutline::of($row?->body)];
    }
}
