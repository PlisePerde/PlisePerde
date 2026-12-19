<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Enums\InfoPageKey;
use App\Enums\PublicationStatus;
use App\Models\Faq;
use App\Models\FaqTranslation;
use App\Models\InfoPage;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\SeoMetadata;
use App\Models\Slug;
use App\Services\Content\FaqItems;
use App\Services\Content\PageBlocks;
use App\Services\Localization\Locales;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Publishes the eight single information pages in every active language (spec 087): frequently asked questions, features, price
 * calculator, prices, colours, varieties, models and customer reviews. The topics were taken from the live site and rewritten
 * around the headings; they live in `database/seeders/data/info-pages/` and carry no brand, price, warranty, number or contact
 * data. The frequently asked questions page is the `faq` page that already existed: its texts stay, its address becomes the live
 * one, and the live questions join the FAQ screen when that screen is empty. A language or an address that already exists on
 * another page is left alone, so an editor's changes are never overwritten and the seeder can be repeated.
 */
final class InfoPagesSeeder extends Seeder
{
    public function run(): void
    {
        $active = app(Locales::class)->codes();

        foreach (InfoPageKey::cases() as $key) {
            /** @var array{kind: string, locales: array<string, array{title: string, slug: string, summary: string|null, meta_title: string|null, meta_description: string|null, blocks: list<array<string, mixed>>, faq?: list<array{question: string, answer: string}>}>, faqs?: list<array<string, array{question: string, answer: string}>>} $definition */
            $definition = json_decode((string) file_get_contents(database_path('seeders/data/info-pages/'.$key->file().'.json')), true, flags: JSON_THROW_ON_ERROR);
            $rows = array_intersect_key($definition['locales'], array_flip($active));

            DB::transaction(function () use ($key, $definition, $rows): void {
                $page = $this->page($key, $definition['kind'], $rows);

                foreach ($rows as $locale => $row) {
                    $this->translate($page, $key, (string) $locale, $row);
                }

                if ($key === InfoPageKey::Faq) {
                    $this->questions($definition['faqs'] ?? []);
                }
            });
        }
    }

    /**
     * @param  array<string, array{slug: string}>  $rows
     */
    private function page(InfoPageKey $key, string $kind, array $rows): Page
    {
        $existing = InfoPage::query()->where('info_key', $key->value)->first()?->page;

        if ($existing instanceof Page) {
            return $existing;
        }

        // The FAQ page predates this screen; the other seven are found by their live address or created.
        $page = $key === InfoPageKey::Faq ? Page::query()->where('kind', FaqItems::PAGE_KIND)->first() : null;
        $knownId = $page?->id;

        foreach ($rows as $locale => $row) {
            $pageId = $knownId ?? Slug::query()->where('locale', $locale)->where('slug', $row['slug'])->value('page_id');

            if ($pageId !== null) {
                $page = Page::query()->where('id', $pageId)->firstOrFail();

                break;
            }
        }

        $page ??= Page::query()->create(['kind' => $kind, 'template_key' => Page::TEMPLATE_DEFAULT, 'status' => PublicationStatus::Published->value, 'published_at' => now()]);
        InfoPage::query()->create(['page_id' => $page->id, 'info_key' => $key->value]);

        return $page;
    }

    /**
     * @param  array{title: string, slug: string, summary: string|null, meta_title: string|null, meta_description: string|null, blocks: list<array<string, mixed>>, faq?: list<array{question: string, answer: string}>}  $row
     */
    private function translate(Page $page, InfoPageKey $key, string $locale, array $row): void
    {
        $own = Slug::query()->where('page_id', $page->id)->where('locale', $locale)->first();
        $taken = Slug::query()->where('locale', $locale)->where('slug', $row['slug'])->where(static fn ($slugs) => $slugs->whereNull('page_id')->orWhere('page_id', '!=', $page->id))->exists();

        if ($taken) {
            return;
        }

        if ($own instanceof Slug) {
            // The live address replaces the old one without leaving a redirect behind: the old address was never published (spec 087).
            if ($key === InfoPageKey::Faq && $own->slug !== $row['slug']) {
                $own->update(['slug' => $row['slug']]);
            }

            if ($key !== InfoPageKey::Faq || PageTranslation::query()->where('page_id', $page->id)->where('locale', $locale)->exists()) {
                return;
            }
        }

        if (PageTranslation::query()->where('page_id', $page->id)->where('locale', $locale)->exists()) {
            return;
        }

        PageTranslation::query()->create([
            'page_id' => $page->id, 'locale' => $locale, 'title' => $row['title'], 'summary' => $row['summary'],
            'content_blocks' => PageBlocks::document($row['blocks']), 'content_version' => PageBlocks::VERSION, 'is_ready' => true,
        ]);

        if (! $own instanceof Slug) {
            Slug::query()->create(['locale' => $locale, 'slug' => $row['slug'], 'page_id' => $page->id, 'is_reserved' => false]);
        }

        if ($row['meta_title'] !== null || $row['meta_description'] !== null || ($row['faq'] ?? []) !== []) {
            SeoMetadata::query()->firstOrCreate(['page_id' => $page->id, 'locale' => $locale], ['meta_title' => $row['meta_title'], 'meta_description' => $row['meta_description'], 'faq' => ($row['faq'] ?? []) === [] ? null : $row['faq']]);
        }
    }

    /**
     * The live questions, adapted, on the FAQ screen; only while that screen holds none, so an editor's questions are never doubled.
     *
     * @param  list<array<string, array{question: string, answer: string}>>  $questions
     */
    private function questions(array $questions): void
    {
        if ($questions === [] || Faq::query()->exists()) {
            return;
        }

        $active = app(Locales::class)->codes();

        foreach ($questions as $order => $perLocale) {
            $faq = Faq::query()->create(['is_active' => true, 'sort_order' => $order]);

            foreach (array_intersect_key($perLocale, array_flip($active)) as $locale => $text) {
                FaqTranslation::query()->create(['faq_id' => $faq->id, 'locale' => (string) $locale, 'question' => $text['question'], 'answer' => $text['answer'], 'is_ready' => true]);
            }
        }
    }
}
