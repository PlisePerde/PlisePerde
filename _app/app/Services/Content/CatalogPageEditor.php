<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Exceptions\Content\PageException;
use App\Models\CatalogPage;
use App\Models\Category;
use App\Models\Page;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the catalogue row of a catalogue page next to its CMS page (spec 085): the product category it presents and its place on the hub. The
 * page text, address and status are saved by PageEditor.
 */
final readonly class CatalogPageEditor
{
    public function __construct(private PageEditor $pages) {}

    /**
     * Saves a catalog page and its row in one transaction; a new page is always a catalog page, never a second hub.
     *
     * @param  array<string, mixed>  $data  the page form data and `catalog` (see `sync`)
     *
     * @throws PageException
     */
    public function save(?Page $page, array $data, User $actor, ?string $seen = null): Page
    {
        return DB::transaction(function () use ($page, $data, $actor, $seen): Page {
            $saved = $this->pages->save($page, $page instanceof Page ? $data : [...$data, 'kind' => Page::KIND_CATALOG], $actor, $seen);

            if ($saved->kind === Page::KIND_CATALOG) {
                $this->sync($saved, (array) ($data['catalog'] ?? []));
            }

            return $saved;
        });
    }

    /**
     * @param  array<string, mixed>  $data  category_id, sort_order
     *
     * @throws PageException
     */
    public function sync(Page $page, array $data): CatalogPage
    {
        if ($page->kind !== Page::KIND_CATALOG) {
            throw new \InvalidArgumentException('Only a catalog page has a catalog row.');
        }

        $categoryId = is_numeric($data['category_id'] ?? null) && (int) $data['category_id'] > 0 ? (int) $data['category_id'] : null;

        if ($categoryId !== null && ! Category::query()->whereKey($categoryId)->exists()) {
            throw PageException::catalog('catalog_category');
        }

        return CatalogPage::query()->updateOrCreate(['page_id' => $page->id], ['category_id' => $categoryId, 'sort_order' => max(0, (int) ($data['sort_order'] ?? 0))]);
    }
}
