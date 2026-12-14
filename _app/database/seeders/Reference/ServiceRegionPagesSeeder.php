<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Enums\PublicationStatus;
use App\Models\District;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\Province;
use App\Models\SeoMetadata;
use App\Models\ServiceRegion;
use App\Models\Slug;
use App\Services\Content\PageBlocks;
use App\Services\Localization\Locales;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Publishes the service regions hub and the page of every country, province, area and district, in the main language only (spec 080).
 * The texts were taken from the live site as plain text, checked and corrected (see the spec) and live in
 * `database/seeders/data/service-regions.json`; no brand, phone, hours or price is in them. The regions come in tree order, so a
 * parent is always made before its children. An address that already exists is left alone, so an editor's changes are never
 * overwritten and the seeder can be repeated.
 */
final class ServiceRegionPagesSeeder extends Seeder
{
    private const string FILE = 'seeders/data/service-regions.json';

    public function run(): void
    {
        /** @var array{hub: array<string, mixed>, regions: list<array<string, mixed>>} $data */
        $data = json_decode((string) file_get_contents(database_path(self::FILE)), true, flags: JSON_THROW_ON_ERROR);
        $locale = app(Locales::class)->default()->code;

        DB::transaction(function () use ($data, $locale): void {
            $this->page(Page::KIND_SERVICE_REGION_HUB, $data['hub'], $locale);
            /** @var array<string, int> $pageIds slug => page id of the regions made so far */
            $pageIds = [];

            foreach ($data['regions'] as $region) {
                $page = $this->page(Page::KIND_SERVICE_REGION, $region, $locale);
                $pageIds[(string) $region['slug']] = $page->id;
                $this->region($page, $region, $pageIds);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function page(string $kind, array $row, string $locale): Page
    {
        $slug = (string) $row['slug'];
        $pageId = Slug::query()->where('locale', $locale)->where('slug', $slug)->value('page_id');

        if ($pageId === null && $kind === Page::KIND_SERVICE_REGION_HUB) {
            $pageId = Page::query()->where('kind', $kind)->value('id');
        }

        $page = $pageId === null
            ? Page::query()->create(['kind' => $kind, 'template_key' => Page::TEMPLATE_DEFAULT, 'status' => PublicationStatus::Published->value, 'published_at' => now()])
            : Page::query()->whereKey($pageId)->firstOrFail();

        if (! PageTranslation::query()->where('page_id', $page->id)->where('locale', $locale)->exists() && ! Slug::query()->where('page_id', $page->id)->where('locale', $locale)->exists()) {
            PageTranslation::query()->create([
                'page_id' => $page->id, 'locale' => $locale, 'title' => $row['title'], 'summary' => $row['summary'],
                'content_blocks' => PageBlocks::document((array) $row['blocks']), 'content_version' => PageBlocks::VERSION, 'is_ready' => true,
            ]);
            Slug::query()->create(['locale' => $locale, 'slug' => $slug, 'page_id' => $page->id, 'is_reserved' => false]);
            SeoMetadata::query()->firstOrCreate(['page_id' => $page->id, 'locale' => $locale], ['meta_title' => $row['meta_title'], 'meta_description' => $row['meta_description'], 'faq' => array_values((array) ($row['faq'] ?? []))]);
        }

        return $page;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, int>  $pageIds
     */
    private function region(Page $page, array $row, array $pageIds): void
    {
        if (ServiceRegion::query()->where('page_id', $page->id)->exists()) {
            return;
        }

        $province = $row['province_code'] === null ? null : Province::query()->where('country_code', 'TR')->where('official_code', $row['province_code'])->first();
        $district = $province === null || $row['district_code'] === null ? null : District::query()->where('province_id', $province->id)->where('official_code', $row['district_code'])->first();
        [$min, $max] = array_map(intval(...), (array) $row['delivery']);

        ServiceRegion::query()->create([
            'page_id' => $page->id, 'parent_page_id' => $row['parent'] === null ? null : ($pageIds[(string) $row['parent']] ?? null), 'level' => $row['level'],
            'place_name' => $row['place_name'], 'province_id' => $province?->id, 'district_id' => $district?->id, 'delivery_min_days' => $min, 'delivery_max_days' => $max, 'sort_order' => (int) $row['sort_order'],
        ]);
    }
}
