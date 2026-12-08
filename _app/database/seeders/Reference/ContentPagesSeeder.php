<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Enums\PublicationStatus;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\Slug;
use App\Services\Content\FaqItems;
use App\Services\Content\PageBlocks;
use App\Services\Localization\Locales;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Publishes the general-knowledge content pages of the storefront in every active language (T-4.10.02, ADR 0162): the
 * pleated / honeycomb / duo comparison, the measuring guide and the FAQ, plus drafts an editor fills in: the company page, installation guide, help centre, warranty, child safety and accessibility (the contact
 * page is a storefront page fed by the settings). Texts live in `database/seeders/data/pages/`.
 * Brand, price, lead time, warranty and contact data are never in them. An address or a language that already exists is
 * left alone, so an editor's changes are never overwritten and the seeder can be repeated. The system slugs (`sss`,
 * `olcu-rehberi`…) are reserved for editors, so the rows are written here, not through the slug registry.
 */
final class ContentPagesSeeder extends Seeder
{
    private const array FILES = ['measuring-guide', 'faq', 'about', 'installation-guide', 'help-center', 'warranty', 'child-safety', 'accessibility-statement'];

    public function run(): void
    {
        $active = app(Locales::class)->codes();

        foreach (self::FILES as $file) {
            /** @var array{kind: string, template?: string, status?: string, locales: array<string, array{title: string, slug: string, summary: string, blocks: list<array<string, mixed>>}>} $definition */
            $definition = require database_path('seeders/data/pages/'.$file.'.php');
            $rows = array_intersect_key($definition['locales'], array_flip($active));

            DB::transaction(function () use ($definition, $rows): void {
                $page = $this->page($definition['kind'], $definition['template'] ?? Page::TEMPLATE_DEFAULT, PublicationStatus::from($definition['status'] ?? PublicationStatus::Published->value), $rows);
                $this->mark($page, $definition['template'] ?? null);

                foreach ($rows as $locale => $row) {
                    $this->translate($page, (string) $locale, $row, $page->status === PublicationStatus::Published);
                }
            });
        }
    }

    /**
     * A page the storefront links by its role (the measuring guide) carries that role as its template key.
     */
    private function mark(Page $page, ?string $template): void
    {
        if ($template !== null) {
            // The condition is read from the database: a page created just now carries only the column default there.
            Page::query()->whereKey($page->id)->where('template_key', 'default')->update(['template_key' => $template]);
        }
    }

    /**
     * @param  array<string, array{slug: string}>  $rows
     */
    private function page(string $kind, string $template, PublicationStatus $status, array $rows): Page
    {
        foreach ($rows as $locale => $row) {
            $pageId = Slug::query()->where('locale', $locale)->where('slug', $row['slug'])->value('page_id');

            if ($pageId !== null) {
                return Page::query()->where('id', $pageId)->firstOrFail();
            }
        }

        // The FAQ page is one page whose address the info pages seeder moved to the live one; it is found by its kind, not recreated under `sss`.
        $existing = $kind === FaqItems::PAGE_KIND ? Page::query()->where('kind', $kind)->first() : null;

        if ($existing !== null) {
            return $existing;
        }

        return Page::query()->create(['kind' => $kind, 'template_key' => $template, 'status' => $status->value, 'published_at' => $status === PublicationStatus::Published ? now() : null]);
    }

    /**
     * @param  array{title: string, slug: string, summary: string, blocks: list<array<string, mixed>>}  $row
     */
    private function translate(Page $page, string $locale, array $row, bool $isReady): void
    {
        $taken = Slug::query()->where('locale', $locale)->where('slug', $row['slug'])->exists();

        if ($taken || PageTranslation::query()->where('page_id', $page->id)->where('locale', $locale)->exists() || Slug::query()->where('page_id', $page->id)->where('locale', $locale)->exists()) {
            return;
        }

        PageTranslation::query()->create([
            'page_id' => $page->id, 'locale' => $locale, 'title' => $row['title'], 'summary' => $row['summary'],
            'content_blocks' => PageBlocks::document($row['blocks']), 'content_version' => PageBlocks::VERSION, 'is_ready' => $isReady,
        ]);
        Slug::query()->create(['locale' => $locale, 'slug' => $row['slug'], 'page_id' => $page->id, 'is_reserved' => false]);
    }
}
