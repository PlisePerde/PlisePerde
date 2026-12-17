<?php

declare(strict_types=1);

namespace App\Services\Legal;

use App\Enums\CorporatePageKey;
use App\Models\CorporatePage;
use App\Services\Content\CorporatePages;
use App\Services\Routing\ContentUrl;

/**
 * Everything a legal group (Sözleşmelerimiz, Politikalarımız) lists: its legal documents, then the content pages it takes in
 * (`legal.groups.{group}.pages`, ADR-0827). The group page, its mirror, the breadcrumb menu of a member and the group's sitemap file all
 * read this one list, so a page that joins a group shows up in every one of them at once.
 *
 * @phpstan-type Card array{label: string, description: string, url: string}
 * @phpstan-type Crumb array{name: string, url: string}
 */
final readonly class LegalGroupMembers
{
    public function __construct(private LegalPages $legal, private CorporatePages $corporate, private ContentUrl $urls) {}

    /**
     * The cards of a group in this language: its published documents in the group's order, then its content pages that are published and
     * ready in the language.
     *
     * @return list<Card>
     */
    public function cards(string $group, string $locale): array
    {
        $cards = $this->legal->members($group, $locale);

        foreach (self::pageKeysOf($group) as $key) {
            $link = $this->corporate->link($key, $locale);

            if ($link !== null) {
                $cards[] = ['label' => $link['name'], 'description' => (string) ($link['summary'] ?? ''), 'url' => $link['path']];
            }
        }

        return $cards;
    }

    /**
     * The group a content page belongs to, or null for a page that is in no group.
     */
    public static function groupOf(CorporatePageKey $key): ?string
    {
        foreach (array_keys(config()->array('legal.groups')) as $group) {
            if (in_array($key, self::pageKeysOf((string) $group), true)) {
                return (string) $group;
            }
        }

        return null;
    }

    /**
     * The group page as the parent step of a member page's breadcrumb, or null while it has no published version in the language.
     *
     * @return Crumb|null
     */
    public function crumb(string $group, string $locale): ?array
    {
        $code = config()->string('legal.groups.'.$group.'.index');
        $link = $this->legal->link($code, $locale);
        $slug = $this->legal->slug($code, $locale);

        return $link === null || $slug === null ? null : ['name' => $link['label'], 'url' => $this->urls->absolute($slug, $locale)];
    }

    /**
     * The content pages of every group: they are edited under Settings › Legal, not on the Corporate screen.
     *
     * @return list<CorporatePageKey>
     */
    public static function pageKeys(): array
    {
        $keys = [];

        foreach (array_keys(config()->array('legal.groups')) as $group) {
            $keys = [...$keys, ...self::pageKeysOf((string) $group)];
        }

        return $keys;
    }

    /**
     * The ids of the stored pages of a group's content pages, for its sitemap file.
     *
     * @return list<int>
     */
    public static function pageIdsOf(string $group): array
    {
        return self::idsOf(self::pageKeysOf($group));
    }

    /**
     * The ids of the stored pages of these corporate keys.
     *
     * @param  list<CorporatePageKey>  $keys
     * @return list<int>
     */
    public static function idsOf(array $keys): array
    {
        return $keys === [] ? [] : array_values(array_map(intval(...), CorporatePage::query()->whereIn('corporate_key', array_map(static fn (CorporatePageKey $key): string => $key->value, $keys))->pluck('page_id')->all()));
    }

    /**
     * @return list<CorporatePageKey>
     */
    private static function pageKeysOf(string $group): array
    {
        return array_values(array_map(static fn (mixed $key): CorporatePageKey => CorporatePageKey::from((string) $key), (array) config('legal.groups.'.$group.'.pages', [])));
    }
}
