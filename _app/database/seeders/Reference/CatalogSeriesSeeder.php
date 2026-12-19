<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Models\CatalogPage;
use App\Models\Slug;
use App\Services\Localization\Locales;
use Illuminate\Database\Seeder;

/**
 * Gives every catalogue page its fabric series (spec 112): the product categories, found by their default-language address, with the
 * cross-section of the cloth and its sentence in every active language (`database/seeders/data/catalog-series.json`). A catalogue that
 * already has a series is left alone, so an editor's choice is never overwritten and the seeder can be repeated.
 */
final class CatalogSeriesSeeder extends Seeder
{
    public function run(): void
    {
        $locales = app(Locales::class);
        $default = $locales->default()->code;
        /** @var array<string, list<array{category: string, edge: string, lines: array<string, string>}>> $catalogs default-language address of the page => its series */
        $catalogs = json_decode((string) file_get_contents(database_path('seeders/data/catalog-series.json')), true, flags: JSON_THROW_ON_ERROR);

        foreach ($catalogs as $slug => $series) {
            $catalog = CatalogPage::query()->where('page_id', Slug::query()->where('locale', $default)->where('slug', $slug)->value('page_id'))->first();

            if ($catalog === null || $catalog->series()->exists()) {
                continue;
            }

            foreach ($series as $order => $row) {
                $categoryId = Slug::query()->where('locale', $default)->where('slug', $row['category'])->value('category_id');

                if ($categoryId === null) {
                    continue;
                }

                $saved = $catalog->series()->create(['category_id' => (int) $categoryId, 'edge_key' => $row['edge'], 'sort_order' => $order]);
                $saved->translations()->createMany(array_map(
                    static fn (string $locale, string $line): array => ['locale' => $locale, 'line' => $line],
                    array_keys($lines = array_intersect_key($row['lines'], array_flip($locales->codes()))), array_values($lines),
                ));
            }
        }
    }
}
