<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Exceptions\Content\PageException;
use App\Models\Brand;
use App\Models\Page;
use App\Models\User;
use App\Services\Cache\CacheVersions;
use App\Services\Catalog\Listing\ListingCatalog;
use App\Services\Promotions\PromotionRowKeys;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the brand row of a brand page next to its CMS page (spec 083): the name products carry and the place on the hub. The
 * page text, address and status are saved by PageEditor. Renaming a brand renames it on its products in the same transaction, so
 * the page never loses its products; two brands never share a name.
 */
final readonly class BrandEditor
{
    public function __construct(private PageEditor $pages, private CacheVersions $versions) {}

    /**
     * Saves a brand page and its row in one transaction; a new page is always a brand page, never a second hub.
     *
     * @param  array<string, mixed>  $data  the page form data and `brand` (see `sync`)
     *
     * @throws PageException
     */
    public function save(?Page $page, array $data, User $actor, ?string $seen = null): Page
    {
        return DB::transaction(function () use ($page, $data, $actor, $seen): Page {
            $saved = $this->pages->save($page, $page instanceof Page ? $data : [...$data, 'kind' => Page::KIND_BRAND], $actor, $seen);

            if ($saved->kind === Page::KIND_BRAND) {
                $this->sync($saved, (array) ($data['brand'] ?? []));
            }

            return $saved;
        });
    }

    /**
     * @param  array<string, mixed>  $data  name, sort_order
     *
     * @throws PageException
     */
    public function sync(Page $page, array $data): Brand
    {
        if ($page->kind !== Page::KIND_BRAND) {
            throw new \InvalidArgumentException('Only a brand page has a brand row.');
        }

        $name = trim((string) ($data['name'] ?? ''));

        if ($name === '') {
            throw PageException::brand('brand_name');
        }

        if (Brand::query()->where('name', $name)->where('page_id', '<>', $page->id)->exists()) {
            throw PageException::brand('brand_taken');
        }

        $current = Brand::query()->where('page_id', $page->id)->first();

        if ($current instanceof Brand && $current->name !== $name) {
            $this->rename($current->name, $name);
        }

        return Brand::query()->updateOrCreate(['page_id' => $page->id], ['name' => $name, 'sort_order' => max(0, (int) ($data['sort_order'] ?? 0))]);
    }

    /**
     * Products and brand targets of promotions are written with the table builder, which no model observer sees, so the caches
     * that show them (listings, pages, mirrors, sitemap, prices) are refreshed here once the transaction commits.
     */
    private function rename(string $from, string $to): void
    {
        DB::table('products')->where('brand', $from)->update(['brand' => $to]);
        DB::table('promotion_targets')->where('target_kind', 'brand')->where('brand', $from)->update([
            'brand' => $to,
            'target_key' => PromotionRowKeys::target(['target_kind' => 'brand', 'brand' => $to])['target_key'],
        ]);

        $this->versions->bumpAfterCommit(ListingCatalog::CACHE_GROUP, CacheVersions::PAGE, CacheVersions::MD, CacheVersions::SITEMAP, CacheVersions::PRICE);
    }
}
