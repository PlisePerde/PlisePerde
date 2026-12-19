<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\FabricEdge;
use App\Exceptions\Content\PageException;
use App\Models\CatalogPage;
use App\Models\CatalogSeries;
use App\Models\Category;
use App\Models\Page;
use App\Models\User;
use App\Services\Localization\Locales;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the catalogue row of a catalogue page next to its CMS page (spec 085): the fabric series it shows (spec 112) and its place on the hub. The
 * page text, address and status are saved by PageEditor.
 */
final readonly class CatalogPageEditor
{
    public const int LINE_MAX = 160;

    public function __construct(private PageEditor $pages, private Locales $locales) {}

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
     * @param  array<string, mixed>  $data  sort_order and `series`: a list of category_id, edge_key and `lines` (locale => sentence) in the order shown
     *
     * @throws PageException
     */
    public function sync(Page $page, array $data): CatalogPage
    {
        if ($page->kind !== Page::KIND_CATALOG) {
            throw new \InvalidArgumentException('Only a catalog page has a catalog row.');
        }

        $catalog = CatalogPage::query()->updateOrCreate(['page_id' => $page->id], ['sort_order' => max(0, (int) ($data['sort_order'] ?? 0))]);

        // A caller that says nothing about the series changes none of them.
        if (array_key_exists('series', $data)) {
            $this->syncSeries($catalog, array_values((array) $data['series']));
        }

        return $catalog->unsetRelations();
    }

    /**
     * Makes the stored series equal to the list: a listed category is updated in place, a new one added, a missing one removed.
     *
     * @param  list<mixed>  $rows
     *
     * @throws PageException
     */
    private function syncSeries(CatalogPage $catalog, array $rows): void
    {
        $rows = array_map(static fn (mixed $row): array => (array) $row, $rows);
        $categories = array_map(static fn (array $row): int => is_numeric($row['category_id'] ?? null) ? (int) $row['category_id'] : 0, $rows);

        if (count(array_unique($categories)) !== count($categories) || Category::query()->whereKey($categories)->count() !== count($categories)) {
            throw PageException::catalog('catalog_category');
        }

        $catalog->series()->whereNotIn('category_id', $categories)->delete();

        foreach ($rows as $order => $row) {
            $edge = $row['edge_key'] ?? null;
            $edge = $edge instanceof FabricEdge ? $edge : FabricEdge::tryFrom((string) $edge);
            $series = CatalogSeries::query()->updateOrCreate(['catalog_page_id' => $catalog->id, 'category_id' => $categories[$order]], ['edge_key' => $edge ?? FabricEdge::Pleat, 'sort_order' => $order]);

            foreach ($this->locales->codes() as $locale) {
                $line = trim((string) (((array) ($row['lines'] ?? []))[$locale] ?? ''));

                $line === ''
                    ? $series->translations()->where('locale', $locale)->delete()
                    : $series->translations()->updateOrCreate(['locale' => $locale], ['line' => mb_substr($line, 0, self::LINE_MAX)]);
            }
        }
    }
}
