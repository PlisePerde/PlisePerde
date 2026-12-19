<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Enums\CorporatePageKey;
use App\Enums\PublicationStatus;
use App\Models\CorporatePage;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\SeoMetadata;
use App\Models\Slug;
use App\Services\Content\PageBlocks;
use App\Services\Localization\Locales;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Publishes the corporate hub and its pages in every active language (spec 090, ADR 0784). The topics were taken from the live site and
 * rewritten without the claims that cannot be checked (counts of projects, clients or countries, capacity, third-party company names);
 * they live in `database/seeders/data/corporate/` and carry no brand, price, warranty, number or contact data. About and Child Safety
 * already exist as standard pages with their own texts: they are taken into the corporate kind and keep every word. An address or a language
 * that already exists is left alone, so an editor's changes are never overwritten and the seeder can be repeated. The hub comes first.
 */
final class CorporatePagesSeeder extends Seeder
{
    /** @var list<CorporatePageKey> the pages written here; About and Child Safety are adopted below */
    private const array WRITTEN = [CorporatePageKey::Hub, CorporatePageKey::References, CorporatePageKey::Gallery, CorporatePageKey::Sustainability, CorporatePageKey::Dealership, CorporatePageKey::BankAccounts];

    /** @var array<string, string> key => the default-language address of the page that already exists */
    private const array ADOPTED = ['about' => 'hakkimizda', 'child_safety' => 'cocuk-guvenligi'];

    public function run(): void
    {
        $active = app(Locales::class)->codes();

        foreach (self::WRITTEN as $key) {
            /** @var array{kind: string, locales: array<string, array{title: string, slug: string, summary: string, meta_title: string|null, meta_description: string|null, blocks: list<array<string, mixed>>, faq?: list<array{question: string, answer: string}>}>} $definition */
            $definition = json_decode((string) file_get_contents(database_path('seeders/data/corporate/'.$key->file().'.json')), true, flags: JSON_THROW_ON_ERROR);
            $rows = array_intersect_key($definition['locales'], array_flip($active));

            DB::transaction(function () use ($definition, $rows, $key): void {
                $page = $this->page($definition['kind'], $rows);

                foreach ($rows as $locale => $row) {
                    $this->translate($page, (string) $locale, $row);
                }

                $this->key($page, $key);
            });
        }

        foreach (self::ADOPTED as $value => $slug) {
            $pageId = Slug::query()->where('locale', app(Locales::class)->default()->code)->where('slug', $slug)->value('page_id');
            $page = $pageId === null ? null : Page::query()->find($pageId);

            if ($page instanceof Page && in_array($page->kind, ['standard', Page::KIND_CORPORATE], true)) {
                DB::transaction(function () use ($page, $value): void {
                    $page->forceFill(['kind' => Page::KIND_CORPORATE])->save();
                    $this->key($page, CorporatePageKey::from($value));
                });
            }
        }
    }

    private function key(Page $page, CorporatePageKey $key): void
    {
        if (! CorporatePage::query()->where('page_id', $page->id)->exists()) {
            CorporatePage::query()->create(['page_id' => $page->id, 'corporate_key' => $key]);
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

        if ($kind === Page::KIND_CORPORATE_HUB && Page::query()->where('kind', $kind)->exists()) {
            return Page::query()->where('kind', $kind)->firstOrFail();
        }

        return Page::query()->create(['kind' => $kind, 'template_key' => Page::TEMPLATE_DEFAULT, 'status' => PublicationStatus::Published->value, 'published_at' => now()]);
    }

    /**
     * @param  array{title: string, slug: string, summary: string, meta_title: string|null, meta_description: string|null, blocks: list<array<string, mixed>>, faq?: list<array{question: string, answer: string}>}  $row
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

        if ($row['meta_title'] !== null || $row['meta_description'] !== null || ($row['faq'] ?? []) !== []) {
            SeoMetadata::query()->firstOrCreate(['page_id' => $page->id, 'locale' => $locale], ['meta_title' => $row['meta_title'], 'meta_description' => $row['meta_description'], 'faq' => ($row['faq'] ?? []) === [] ? null : $row['faq']]);
        }
    }
}
