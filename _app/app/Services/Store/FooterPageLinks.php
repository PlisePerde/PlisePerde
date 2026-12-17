<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Enums\PublicationStatus;
use App\Models\Page;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\StorePages;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * The footer's built-in page links while no footer menu is filled in: contact, order lookup, shop reviews, the blog, the
 * service pages, the fabric sample page and the published company pages of the visitor's language (CRW-24, ADR-0831).
 */
final readonly class FooterPageLinks
{
    /** @var array<string, string> page-map key => title translation key */
    public const array FIXED = [
        'contact' => 'contact_page.title',
        'order.lookup' => 'store.lookup.title',
        'store.reviews' => 'product_reviews.page.title',
        'blog' => 'store.blog.title',
        'appointment.request' => 'store.appointment.title',
        'site-map' => 'layout.sitemap.title',
    ];

    private const int COMPANY_PAGES = 12;

    public function __construct(private StorePages $pages, private ContentUrl $urls, private SamplePage $samples) {}

    /**
     * @return list<array{label: string, url: string}>
     */
    public function links(): array
    {
        $locale = app()->getLocale();
        $links = [];

        foreach (self::FIXED as $key => $title) {
            $links[] = ['label' => (string) __($title), 'url' => $this->pages->url($key)];
        }

        $samples = $this->samples->url($locale);

        if ($samples !== null) {
            $links[] = ['label' => (string) __('samples.title'), 'url' => $samples];
        }

        foreach ($this->companyPages($locale) as $page) {
            $links[] = ['label' => (string) $page->title, 'url' => $this->urls->path((string) $page->slug, $locale)];
        }

        return $links;
    }

    /**
     * The published company pages of a language, as the built-in footer lists them.
     *
     * @return array<int, stdClass> id, title and slug
     */
    public function companyPages(string $locale): array
    {
        return DB::table('pages')->join('page_translations', 'page_translations.page_id', '=', 'pages.id')
            ->join('slugs', static fn ($join) => $join->on('slugs.page_id', '=', 'pages.id')->on('slugs.locale', '=', 'page_translations.locale'))
            ->where('pages.status', PublicationStatus::Published->value)->whereNotIn('pages.kind', ['legal', Page::KIND_HOME, ...Page::SERVICE_REGION_KINDS, ...Page::USAGE_AREA_KINDS, ...Page::SERVICE_OFFERING_KINDS, ...Page::BRAND_KINDS, ...Page::BLOG_CATEGORY_KINDS, ...Page::MOUNTING_KINDS, ...Page::CATALOG_KINDS, ...Page::INFO_KINDS])
            ->where('page_translations.locale', $locale)->where('page_translations.is_ready', true)
            ->orderBy('pages.id')->limit(self::COMPANY_PAGES)->get(['pages.id', 'page_translations.title', 'slugs.slug'])->all();
    }
}
