<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Enums\PublicationStatus;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\SeoMetadata;
use App\Models\Slug;
use App\Services\Content\PageBlocks;
use App\Services\Localization\Locales;
use App\Services\Media\MediaFolders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Publishes the comparisons hub and its seventeen comparison pages in every active language (spec 079). The texts were taken from the
 * live site as plain text and live in `database/seeders/data/comparison-pages/`; no brand, price or contact data is in them.
 * An address or a language that already exists is left alone, so an editor's changes are never overwritten and the seeder
 * can be repeated. The hub comes first: comparison pages are listed after it in the order of these files.
 */
final class ComparisonPagesSeeder extends Seeder
{
    /** The library folder the card pictures of the comparison pages are kept in. */
    public const string PICTURE_FOLDER = 'Karşılaştırmalar';

    private const array FILES = ['comparisons-hub', 'zebra', 'roller', 'venetian', 'sheer', 'honeycomb', 'duette', 'curtain', 'panel', 'screen', 'zip', 'blackout', 'vertical', 'kruvaze', 'rustik', 'silhouette', 'insectscreen', 'pleatedscreen'];

    public function run(): void
    {
        $active = app(Locales::class)->codes();
        app(MediaFolders::class)->root(self::PICTURE_FOLDER);

        foreach (self::FILES as $file) {
            /** @var array{kind: string, locales: array<string, array{title: string, slug: string, summary: string, meta_title: string|null, meta_description: string|null, blocks: list<array<string, mixed>>}>} $definition */
            $definition = json_decode((string) file_get_contents(database_path('seeders/data/comparison-pages/'.$file.'.json')), true, flags: JSON_THROW_ON_ERROR);
            $rows = array_intersect_key($definition['locales'], array_flip($active));

            DB::transaction(function () use ($definition, $rows): void {
                $page = $this->page($definition['kind'], $rows);

                foreach ($rows as $locale => $row) {
                    $this->translate($page, (string) $locale, $row);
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

        if ($kind === Page::KIND_COMPARISON_HUB && Page::query()->where('kind', $kind)->exists()) {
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

        $split = (new ComparisonFaqSplitter)->split($row['blocks']);

        PageTranslation::query()->create([
            'page_id' => $page->id, 'locale' => $locale, 'title' => $row['title'], 'summary' => $row['summary'],
            'content_blocks' => PageBlocks::document($split['blocks']), 'content_version' => PageBlocks::VERSION, 'is_ready' => true,
        ]);
        Slug::query()->create(['locale' => $locale, 'slug' => $row['slug'], 'page_id' => $page->id, 'is_reserved' => false]);

        if ($row['meta_title'] !== null || $row['meta_description'] !== null || $split['faq'] !== []) {
            SeoMetadata::query()->firstOrCreate(['page_id' => $page->id, 'locale' => $locale], ['meta_title' => $row['meta_title'], 'meta_description' => $row['meta_description'], 'faq' => $split['faq'] === [] ? null : $split['faq']]);
        }
    }
}
