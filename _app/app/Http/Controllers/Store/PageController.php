<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Contracts\ContentTypePage;
use App\Data\Media\ResponsiveImage;
use App\Enums\CorporatePageKey;
use App\Enums\PublicationStatus;
use App\Enums\ServiceOfferingKey;
use App\Models\CatalogPage;
use App\Models\Mounting;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\ServiceOffering;
use App\Models\ServiceRegion;
use App\Models\Slug;
use App\Models\UsageArea;
use App\Services\Content\AuthorPages;
use App\Services\Content\BrandPages;
use App\Services\Content\CatalogPages;
use App\Services\Content\ComparisonPages;
use App\Services\Content\ContentBlockData;
use App\Services\Content\CorporatePages;
use App\Services\Content\FaqItems;
use App\Services\Content\GalleryGroups;
use App\Services\Content\HeadingAnchors;
use App\Services\Content\InfoPages;
use App\Services\Content\MountingPages;
use App\Services\Content\PageBlocks;
use App\Services\Content\PageEditor;
use App\Services\Content\ReadingTime;
use App\Services\Content\ReferenceGroups;
use App\Services\Content\ServiceOfferingFacts;
use App\Services\Content\ServiceOfferingPages;
use App\Services\Content\ServiceRegionCoverage;
use App\Services\Content\ServiceRegionPages;
use App\Services\Content\SystemPages;
use App\Services\Content\UsageAreaPages;
use App\Services\Legal\LegalGroupMembers;
use App\Services\Localization\Locales;
use App\Services\Pricing\PriceListPage;
use App\Services\Regions\DealerNetwork;
use App\Services\Routing\ContentUrl;
use App\Services\Search\SearchProductCards;
use App\Services\Seo\ContentAlternates;
use App\Services\Seo\JsonLdBuilder;
use App\Services\Seo\MarkdownMirror;
use App\Services\Seo\SeoMetaResolver;
use App\Services\Store\BreadcrumbMenus;
use App\Services\Store\ContentVersions;
use App\Services\Store\ListingCards;
use App\Services\Store\SampleCatalog;
use App\Services\Store\SampleSets;
use App\ValueObjects\SeoTarget;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * A CMS page: published and ready in this language, otherwise a real 404 (PM-13); archived pages are gone (410).
 */
final readonly class PageController implements ContentTypePage
{
    public function __construct(private ContentUrl $urls, private JsonLdBuilder $jsonLd, private MarkdownMirror $mirror, private ContentAlternates $alternates, private SeoMetaResolver $seo, private ContentVersions $versions, private ContentBlockData $blockData, private AuthorPages $authors, private FaqItems $faqs, private SystemPages $systems, private ComparisonPages $comparisons, private ServiceRegionPages $regions, private ServiceRegionCoverage $coverage, private Locales $locales, private UsageAreaPages $usageAreas, private ServiceOfferingPages $offerings, private ServiceOfferingFacts $offeringFacts, private SampleCatalog $sampleCatalog, private SampleSets $sampleSets, private BrandPages $brands, private MountingPages $mountings, private CatalogPages $catalogs, private SearchProductCards $products, private ListingCards $listingCards, private InfoPages $infoPages, private CorporatePages $corporate, private GalleryGroups $gallery, private ReferenceGroups $references, private DealerNetwork $dealers, private PriceListPage $priceList, private LegalGroupMembers $legalGroups) {}

    public function show(Slug $slug, string $locale, Request $request): View
    {
        $page = Page::findOrFail($slug->page_id);

        // Service regions exist in the default language only: another country or city would be a doorway page.
        abort_if(in_array($page->kind, Page::SERVICE_REGION_KINDS, true) && $locale !== $this->locales->default()->code, 404);
        // A brand page lives under the brand segment only (ADR-0777); its slug at the root would be a second address.
        abort_if($page->kind === Page::KIND_BRAND, 404);
        // The same holds for a blog category page (ADR-0803).
        abort_if($page->kind === Page::KIND_BLOG_CATEGORY, 404);
        abort_if($page->status === PublicationStatus::Archived, 410);
        $this->versions->refuse($page, $locale);
        $translation = $page->translation($locale);
        abort_unless($page->status === PublicationStatus::Published && $translation instanceof PageTranslation && $translation->is_ready, 404);

        return view('store.page', $this->viewData($page, $translation, $slug->slug, $locale));
    }

    /**
     * What the page view draws, for the published page and for the panel preview of a draft.
     *
     * @return array<string, mixed>
     */
    public function viewData(Page $page, PageTranslation $translation, string $slug, string $locale): array
    {
        $url = $this->urls->absolute($slug, $locale);
        $isHub = $page->kind === Page::KIND_SYSTEM_HUB;
        $isSystem = $page->kind === Page::KIND_SYSTEM;
        $isComparisonHub = $page->kind === Page::KIND_COMPARISON_HUB;
        $isComparison = $page->kind === Page::KIND_COMPARISON_ITEM;
        $isRegionHub = $page->kind === Page::KIND_SERVICE_REGION_HUB;
        $isUsageHub = $page->kind === Page::KIND_USAGE_AREA_HUB;
        $isOfferingHub = $page->kind === Page::KIND_SERVICE_OFFERING_HUB;
        $usage = $this->usageAreas->areaOf($page);
        $offering = $this->offerings->offeringOf($page);
        $mounting = $this->mountings->mountingOf($page);
        $catalog = $this->catalogs->catalogOf($page);
        $corporateKey = $this->corporate->keyOf($page);
        // A corporate page a legal group takes in (Child Safety → Politikalarımız) hangs under that group page, not under the hub (ADR-0827).
        $legalGroup = $corporateKey === null ? null : LegalGroupMembers::groupOf($corporateKey);
        $region = $this->regions->regionOf($page);
        $hub = match (true) {
            $isSystem => $this->systems->hubCrumb($locale),
            $isComparison => $this->comparisons->hubCrumb($locale),
            $region instanceof ServiceRegion => $this->regions->hubCrumb($locale),
            $usage instanceof UsageArea => $this->usageAreas->hubCrumb($locale),
            $offering instanceof ServiceOffering => $this->offerings->hubCrumb($locale),
            $mounting instanceof Mounting => $this->mountings->hubCrumb($locale),
            $catalog instanceof CatalogPage => $this->catalogs->hubCrumb($locale),
            $legalGroup !== null => $this->legalGroups->crumb($legalGroup, $locale),
            $corporateKey !== null && $corporateKey !== CorporatePageKey::Hub => $this->corporate->hubCrumb($locale),
            default => null,
        };
        $ancestors = $region instanceof ServiceRegion ? $this->regions->ancestors($region, $locale) : [];
        $trail = $this->jsonLd->trail($locale, $translation->title, $url, [...($hub === null ? [] : [$hub]), ...$ancestors]);
        $blocks = (array) ($translation->content_blocks['blocks'] ?? []);
        $seo = $this->seo->resolve(SeoTarget::of($page), $locale, 'page', $translation->title, [$translation->summary, PageBlocks::bodyText($blocks)]);
        $byline = in_array($page->kind, PageEditor::BYLINE_KINDS, true) || $isComparisonHub;
        $author = $byline ? $page->author : null;
        // The FAQ page also shows the questions of the FAQ screen; the markup is written from the same list (ICR-19).
        $faq = [...$seo->faq, ...$this->faqs->forPage($page->kind, $locale)];

        $cards = $isHub ? $this->systems->cards($locale) : [];
        $comparisonCards = $isComparisonHub ? $this->comparisons->cards($locale) : [];
        $questions = [...PageBlocks::faqItems(['blocks' => $blocks]), ...$faq];
        $regionHub = $isRegionHub ? $this->regions->hub($locale) : null;
        $around = $region instanceof ServiceRegion ? $this->regions->around($region, $locale) : null;
        $mode = $region instanceof ServiceRegion ? $this->coverage->modeOf($region) : null;
        $catalogue = $isUsageHub ? $this->usageAreas->catalogue($locale) : [];
        $sameGroup = $usage instanceof UsageArea ? $this->usageAreas->sameGroup($usage, $locale) : [];
        $offeringCards = $isOfferingHub ? $this->offerings->cards($locale) : [];
        $isMountingHub = $page->kind === Page::KIND_MOUNTING_HUB;
        $mountingCards = $isMountingHub ? $this->mountings->cards($locale) : [];
        $isCatalogHub = $page->kind === Page::KIND_CATALOG_HUB;
        $catalogCards = $isCatalogHub ? $this->catalogs->cards($locale) : [];
        $catalogItems = $catalog instanceof CatalogPage ? $this->products->for($this->catalogs->productIds($catalog), $locale) : [];
        $infoKey = $this->infoPages->keyOf($page);
        $info = $infoKey === null ? null : $this->infoPages->section($infoKey, $locale);
        $infoItems = $info === null ? [] : [...array_map(static fn (array $card): array => ['name' => (string) ($card['name'] ?? ''), 'url' => (string) ($card['url'] ?? '')], $info['products']), ...array_map(static fn (array $link): array => ['name' => $link['name'], 'url' => $link['url']], $info['varieties'])];
        $isBrandHub = $page->kind === Page::KIND_BRAND_HUB;
        $brandCards = $isBrandHub ? $this->brands->cards($locale) : [];
        $isCorporateHub = $corporateKey === CorporatePageKey::Hub;
        $corporateCards = $isCorporateHub ? $this->corporate->cards($locale) : [];
        $galleryGroups = $corporateKey === CorporatePageKey::Gallery ? $this->gallery->forPage($page, $locale) : [];
        $referenceGroups = $corporateKey === CorporatePageKey::References ? $this->references->forPage($page, $locale) : [];
        $dealerRegions = $corporateKey === CorporatePageKey::Dealership ? $this->dealers->regions($locale) : [];
        $jsonLd = match (true) {
            $isCorporateHub => $this->jsonLd->corporateHub($translation->title, $translation->summary, $url, $locale, $trail, array_map(static fn (array $link): array => ['name' => $link['name'], 'url' => $link['url']], $corporateCards), $questions),
            $referenceGroups !== [] => $this->jsonLd->referencesPage($translation->title, $translation->summary, $url, $locale, $trail, $referenceGroups, $questions),
            $corporateKey === CorporatePageKey::Dealership => $this->jsonLd->dealershipPage($translation->title, $translation->summary, $url, $locale, $trail, (string) __('store.corporate.dealer.network_title'), $dealerRegions, $questions),
            $corporateKey !== null => $this->jsonLd->corporatePage($translation->title, $translation->summary, $url, $locale, $trail, $corporateKey === CorporatePageKey::About, $questions, array_merge([], ...array_column($galleryGroups, 'pictures'))),
            $isCatalogHub => $this->jsonLd->catalogHub($translation->title, $translation->summary, $url, $locale, $trail, array_map(static fn (array $link): array => ['name' => $link['name'], 'url' => $link['url']] + ($link['image'] === null ? [] : ['image' => $link['image']->url]), $catalogCards), $questions),
            $catalog instanceof CatalogPage => $this->jsonLd->catalog($translation->title, $translation->summary, $url, $locale, $trail, $hub, $questions),
            $isMountingHub => $this->jsonLd->mountingHub($translation->title, $translation->summary, $url, $locale, $trail, array_map(static fn (array $link): array => ['name' => $link['name'], 'url' => $link['url']], $mountingCards), $questions),
            $mounting instanceof Mounting => $this->jsonLd->mounting($translation->title, $translation->summary, $url, $locale, $trail, $hub, $questions, PageBlocks::firstSteps($blocks)),
            $isBrandHub => $this->jsonLd->brandHub($translation->title, $translation->summary, $url, $locale, $trail, array_map(static fn (array $link): array => ['name' => $link['name'], 'url' => $link['url']], $brandCards), $questions),
            $isOfferingHub => $this->jsonLd->serviceOfferingHub($translation->title, $translation->summary, $url, $locale, $trail, array_map(static fn (array $link): array => ['name' => $link['name'], 'url' => $link['url']], $offeringCards), $questions),
            $offering instanceof ServiceOffering => $this->jsonLd->serviceOffering($translation->title, $translation->summary, $url, $locale, $trail, $offering->offering_key->serviceType(), (string) __('store.usage_areas.country'), $hub, $questions),
            $isUsageHub => $this->jsonLd->usageAreaHub($translation->title, $translation->summary, $url, $locale, $trail, array_map(static fn (array $link): array => ['name' => $link['name'], 'url' => $link['url']], $this->usageAreas->flat($locale)), $questions),
            $usage instanceof UsageArea => $this->jsonLd->usageArea($translation->title, $translation->summary, $url, $locale, $trail, (string) __('store.usage_areas.service_type'), $usage->group_key->getLabel(), (string) __('store.usage_areas.country'), $hub, $questions, array_map(static fn (array $link): array => ['name' => $link['name'], 'url' => $link['url']], $sameGroup)),
            $isRegionHub => $this->jsonLd->serviceRegionHub($translation->title, $translation->summary, $url, $locale, $trail, array_map(static fn (array $link): array => ['name' => $link['title'], 'url' => $link['url']], $regionHub['roots'] ?? []), $questions),
            $region instanceof ServiceRegion && $around !== null => $this->jsonLd->serviceRegion(
                $translation->title, $translation->summary, $url, $locale, $trail, $region->place_name, $region->level === ServiceRegion::LEVEL_COUNTRY, (string) __('store.service_regions.service_type.'.$mode),
                $around['parent'] === null ? $hub : ['name' => $around['parent']['name'], 'url' => $around['parent']['url']],
                array_map(static fn (array $link): array => ['name' => $link['title'], 'url' => $link['url']], $around['children']), $questions,
            ),
            $isHub => $this->jsonLd->systemHub($translation->title, $translation->summary, $url, $locale, $trail, array_map(static fn (array $card): array => ['name' => $card['title'], 'url' => $card['url']], $cards), $questions),
            $isSystem => $this->jsonLd->system($translation->title, $translation->summary, $url, $locale, $trail, $questions, $hub, (string) __('store.systems.service_type'), (string) __('store.usage_areas.country'), array_values(array_map(static fn (array $card): array => ['name' => $card['title'], 'url' => $card['url']], array_filter($this->systems->cards($locale), static fn (array $card): bool => $card['url'] !== $url)))),
            $isComparisonHub => $this->jsonLd->comparisonHub($translation->title, $translation->summary, $url, $locale, $trail, array_map(static fn (array $card): array => ['name' => $card['title'], 'url' => $card['url']] + ($card['image'] instanceof ResponsiveImage ? ['image' => $card['image']->url] : []), $comparisonCards), $questions, $translation->updated_at?->toIso8601String(), $page->published_at?->toIso8601String()),
            $isComparison => $this->jsonLd->comparison($translation->title, $translation->summary, $url, $locale, $trail, $questions, $this->comparisons->compared($blocks), $hub, $page->published_at?->toIso8601String(), $translation->updated_at?->toIso8601String()),
            $info !== null && $info['atlas'] !== null => $this->jsonLd->withPriceList($this->jsonLd->infoPage($translation->title, $translation->summary, $url, $locale, $trail, $infoItems, $questions), (array) $this->priceList->offerCatalog($info['atlas'], $url, (string) __('store.price_map.list_title')), $url, $info['atlas']['updated']['iso'] ?? null),
            $info !== null => $this->jsonLd->infoPage($translation->title, $translation->summary, $url, $locale, $trail, $infoItems, $questions),
            default => $this->jsonLd->page($translation->title, $translation->summary, $url, $locale, $trail, $questions),
        };

        $shown = $this->blockData->fill($blocks, $locale);
        // The comparison and the systems hub show their introduction first, then the cards, then the matrix and the rest.
        $firstHeading = $isComparisonHub || $isHub || $isUsageHub ? array_find_key($shown, static fn (array $block): bool => ($block['type'] ?? null) === 'heading') : null;
        $intro = $firstHeading === null ? [] : array_slice($shown, 0, $firstHeading);
        $shown = $firstHeading === null ? $shown : array_slice($shown, $firstHeading);

        return [
            'isComparison' => $isComparison,
            'cover' => $isComparison ? $this->comparisons->cover($page, $locale, $translation->title) : null,
            'introBlocks' => $intro,
            'relatedSourceId' => $page->id,
            'info' => $info,
            'corporateCards' => $corporateCards,
            'galleryGroups' => $galleryGroups,
            // Below the photo groups the gallery's own text reads as a folded guide, like the home article (ADR-0824); its contents
            // list names the main headings only, so it stays as short as the text it stands beside while folded.
            'galleryGuide' => $corporateKey === CorporatePageKey::Gallery && $shown !== [] ? [
                'title' => (string) __('store.gallery_guide'),
                'anchors' => array_values(array_filter(HeadingAnchors::of($shown), static fn (array $anchor): bool => $anchor['level'] === 2)),
                'minutes' => ReadingTime::minutes($shown),
            ] : null,
            'referenceGroups' => $referenceGroups,
            'dealerRegions' => $dealerRegions,
            'corporate' => $corporateKey === null || $isCorporateHub ? null : ['key' => $corporateKey->value, 'accounts' => $corporateKey === CorporatePageKey::BankAccounts ? $this->corporate->bankAccounts() : [], 'dealer' => $corporateKey === CorporatePageKey::Dealership, 'hub' => $hub],
            'brandCards' => $brandCards,
            'catalogCards' => $catalogCards,
            'catalog' => $catalog instanceof CatalogPage ? ['cards' => array_map(fn ($item): array => $this->listingCards->card($item, false), $catalogItems), 'category' => $this->catalogs->categoryLink($catalog, $locale), 'others' => $this->catalogs->others($catalog, $locale), 'hub' => $hub] : null,
            'mountingCards' => $mountingCards,
            'mounting' => $mounting instanceof Mounting ? ['others' => $this->mountings->others($mounting, $locale), 'hub' => $hub] : null,
            'offeringCards' => $offeringCards,
            // The sample service page carries the sample catalogue itself (ADR-0831), set by set (ADR-0832); the sets go to its mirror.
            'offering' => $offering instanceof ServiceOffering ? ['facts' => $this->offeringFacts->for($offering, $locale), 'others' => $this->offerings->others($offering, $locale), 'hub' => $hub,
                'samples' => $offering->offering_key === ServiceOfferingKey::Sample ? $this->sampleSetsWithFabrics($locale) : []] : null,
            'usageCatalogue' => $catalogue,
            'usageArea' => $usage instanceof UsageArea ? ['group' => $usage->group_key->getLabel(), 'others' => $sameGroup, 'hub' => $hub] : null,
            'regionHub' => $regionHub,
            'region' => $region instanceof ServiceRegion ? ['mode' => $mode, 'place' => $region->place_name, 'days' => $this->regions->days($region), 'level' => $region->level, 'products' => $this->infoPages->catalogueCards($locale, config()->integer('listing.region_page_products')), 'allProductsPath' => $this->infoPages->modelsPath($locale), ...(array) $around] : null,
            'systems' => $cards,
            'comparisons' => $comparisonCards,
            'alternates' => $this->alternates->for($page, $locale),
            'title' => $translation->title,
            'summary' => $translation->summary,
            'blocks' => $isComparisonHub ? $this->comparisons->linkMatrix($shown, $comparisonCards) : $shown,
            'faq' => $faq,
            // The FAQ page's own title already names the list, so its questions sit right under it without a second "FAQ" heading.
            'faqTitled' => $page->kind !== FaqItems::PAGE_KIND,
            'byline' => $byline ? ['author' => $author?->name, 'authorUrl' => $this->authors->linkFor($author, $locale), 'published' => $isComparisonHub ? null : $page->published_at, 'updated' => $translation->updated_at] : null,
            'canonical' => $url,
            'seo' => $seo,
            'markdownUrl' => $this->mirror->offers($page, $locale) ? $this->mirror->url($slug, $locale) : null,
            'breadcrumbs' => app(BreadcrumbMenus::class)->attach($this->jsonLd->crumbs($trail), 1, $hub === null ? [] : match (true) {
                $isSystem => $this->systems->cards($locale),
                $isComparison => $this->comparisons->cards($locale),
                $offering instanceof ServiceOffering => $this->offerings->cards($locale),
                $mounting instanceof Mounting => $this->mountings->cards($locale),
                $catalog instanceof CatalogPage => $this->catalogs->cards($locale),
                $usage instanceof UsageArea => $this->usageAreas->flat($locale),
                $region instanceof ServiceRegion => $this->regions->hub($locale)['provinces'],
                $legalGroup !== null => $this->legalGroups->cards($legalGroup, $locale),
                $corporateKey !== null && $corporateKey !== CorporatePageKey::Hub => $this->corporate->cards($locale),
                default => [],
            }, (string) parse_url($url, PHP_URL_PATH)),
            'jsonLd' => $jsonLd,
        ];
    }

    /**
     * The sample sets of the sample page with the names of their fabrics, the way its mirror lists them (ADR-0832).
     *
     * @return list<array{name: string, path: string, summary: string}>
     */
    private function sampleSetsWithFabrics(string $locale): array
    {
        $fabrics = $this->sampleCatalog->fabrics($locale);
        $sets = [];

        foreach ($this->sampleSets->all($locale) as $set) {
            $names = array_column(array_filter($fabrics, static fn (array $fabric): bool => $fabric['set'] === $set['id']), 'name');

            if ($names !== []) {
                $sets[] = ['name' => $set['name'], 'path' => $set['path'], 'summary' => implode(', ', $names)];
            }
        }

        return $sets;
    }
}
