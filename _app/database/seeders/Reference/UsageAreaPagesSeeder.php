<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Enums\PublicationStatus;
use App\Enums\UsageAreaGroup;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\SeoMetadata;
use App\Models\Slug;
use App\Models\UsageArea;
use App\Services\Content\PageBlocks;
use App\Services\Localization\Locales;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Publishes the usage areas hub and its thirty-one usage area pages in every active language (spec 081). The texts were taken
 * from the live site, then rewritten around each space and its headings, and live in `database/seeders/data/usage-areas/`;
 * no brand, price, warranty or contact data is in them. The addresses are the ones the live site already had in every language.
 * An address, a language or a group that already exists is left alone, so an editor's changes are never overwritten and the
 * seeder can be repeated. The hub comes first.
 */
final class UsageAreaPagesSeeder extends Seeder
{
    private const array FILES = [
        'hub', 'kitchen', 'living-room', 'bedroom', 'kids-room', 'teen-room', 'study-room', 'bathroom-and-wc', 'glazed-balcony', 'villa', 'prefab-house', 'entryway',
        'office', 'shop', 'cafe-and-restaurant', 'hotel', 'gym', 'conservatory', 'veranda', 'attic', 'tiny-house', 'thermal-insulated', 'caravan', 'boat-and-yacht', 'ship',
        'sloped-window', 'skylight', 'triangle-trapezoid-window', 'hospital', 'clinic', 'kindergarten', 'laboratory',
    ];

    public function run(): void
    {
        $active = app(Locales::class)->codes();

        foreach (self::FILES as $order => $file) {
            /** @var array{kind: string, group?: string, locales: array<string, array{title: string, slug: string, summary: string, meta_title: string|null, meta_description: string|null, blocks: list<array<string, mixed>>}>} $definition */
            $definition = json_decode((string) file_get_contents(database_path('seeders/data/usage-areas/'.$file.'.json')), true, flags: JSON_THROW_ON_ERROR);
            $rows = array_intersect_key($definition['locales'], array_flip($active));

            DB::transaction(function () use ($definition, $rows, $order): void {
                $page = $this->page($definition['kind'], $rows);

                foreach ($rows as $locale => $row) {
                    $this->translate($page, (string) $locale, $row);
                }

                if ($page->kind === Page::KIND_USAGE_AREA && ! UsageArea::query()->where('page_id', $page->id)->exists()) {
                    UsageArea::query()->create(['page_id' => $page->id, 'group_key' => UsageAreaGroup::from((string) ($definition['group'] ?? '')), 'sort_order' => $order]);
                }
            });
        }
    }

    /**
     * @param  array<string, array{slug: string}>  $rows
     */
    private function page(string $kind, array $rows): Page
    {
        foreach ($rows as $locale => $row) {
            $pageId = Slug::query()->where('locale', $locale)->where('slug', $row['slug'])->value('page_id');

            if ($pageId !== null) {
                return Page::query()->where('id', $pageId)->firstOrFail();
            }
        }

        if ($kind === Page::KIND_USAGE_AREA_HUB && Page::query()->where('kind', $kind)->exists()) {
            return Page::query()->where('kind', $kind)->firstOrFail();
        }

        return Page::query()->create(['kind' => $kind, 'template_key' => Page::TEMPLATE_DEFAULT, 'status' => PublicationStatus::Published->value, 'published_at' => now()]);
    }

    /**
     * @param  array{title: string, slug: string, summary: string, meta_title: string|null, meta_description: string|null, blocks: list<array<string, mixed>>}  $row
     */
    private function translate(Page $page, string $locale, array $row): void
    {
        $taken = Slug::query()->where('locale', $locale)->where('slug', $row['slug'])->exists();

        if ($taken || PageTranslation::query()->where('page_id', $page->id)->where('locale', $locale)->exists() || Slug::query()->where('page_id', $page->id)->where('locale', $locale)->exists()) {
            return;
        }

        PageTranslation::query()->create([
            'page_id' => $page->id, 'locale' => $locale, 'title' => $row['title'], 'summary' => $row['summary'],
            'content_blocks' => PageBlocks::document($row['blocks']), 'content_version' => PageBlocks::VERSION, 'is_ready' => true,
        ]);
        Slug::query()->create(['locale' => $locale, 'slug' => $row['slug'], 'page_id' => $page->id, 'is_reserved' => false]);

        if ($row['meta_title'] !== null || $row['meta_description'] !== null) {
            SeoMetadata::query()->firstOrCreate(['page_id' => $page->id, 'locale' => $locale], ['meta_title' => $row['meta_title'], 'meta_description' => $row['meta_description'], 'faq' => array_values((array) ($row['faq'] ?? []))]);
        }
    }
}
