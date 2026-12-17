<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Contracts\ContentTypePage;
use App\Enums\ProductType;
use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Models\Slug;
use App\Models\Zone;
use App\Services\Analytics\EcommerceEvents;
use App\Services\Cache\PageCache\PageCacheStore;
use App\Services\Catalog\ProductCategories;
use App\Services\Catalog\ProductDescriptionBlocks;
use App\Services\Content\BrandPages;
use App\Services\Content\ContentBlockData;
use App\Services\Content\RichText;
use App\Services\Pricing\MemberStartingPrice;
use App\Services\Pricing\PriceDisplay;
use App\Services\Production\DeliveryDateEstimator;
use App\Services\Questions\ProductQuestionService;
use App\Services\Reviews\ReviewPhotoFilter;
use App\Services\Reviews\ReviewService;
use App\Services\Routing\ContentUrl;
use App\Services\Seo\ContentAlternates;
use App\Services\Seo\JsonLdBuilder;
use App\Services\Seo\MarkdownMirror;
use App\Services\Seo\RelatedLinks;
use App\Services\Seo\SeoMetaResolver;
use App\Services\Store\BreadcrumbMenus;
use App\Services\Store\ContentVersions;
use App\Services\Store\FabricComparison;
use App\Services\Store\PreselectedVariant;
use App\Services\Store\ProductAssurances;
use App\Services\Store\ProductCertificates;
use App\Services\Store\ProductDispatchNotice;
use App\Services\Store\ProductFacts;
use App\Services\Store\ProductLeadTime;
use App\Services\Store\ProductLimitationText;
use App\Services\Store\ProductPageExtras;
use App\Services\Store\ProductPriceBlock;
use App\Services\Store\ProductSafetyNotices;
use App\Services\Store\ProductShippingNote;
use App\Services\Store\ProductText;
use App\Services\Store\ProductVideo;
use App\Settings\AppearanceSettings;
use App\Settings\ReturnSettings;
use App\ValueObjects\SeoTarget;
use App\ValueObjects\ShownContent;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * The product page (routing.md §2.2): published and translated, otherwise 404; an archived product is gone (410) unless the
 * resolver sends the visitor to its category (URL-50).
 */
final readonly class ProductController implements ContentTypePage
{
    public function __construct(
        private ContentUrl $urls,
        private JsonLdBuilder $jsonLd,
        private MarkdownMirror $mirror,
        private ReviewService $reviews,
        private ReviewPhotoFilter $photoFilter,
        private EcommerceEvents $events,
        private ProductPageExtras $extras,
        private ContentAlternates $alternates,
        private SeoMetaResolver $seo,
        private ProductPriceBlock $priceBlock,
        private ProductAssurances $assurances,
        private ProductDispatchNotice $dispatchNotice,
        private ContentVersions $versions,
        private ProductCategories $productCategories,
        private ProductText $text,
        private PreselectedVariant $preselected,
        private RelatedLinks $related,
        private DeliveryDateEstimator $delivery,
        private PriceDisplay $prices,
        private ReturnSettings $returns,
    ) {}

    public function show(Slug $slug, string $locale, Request $request): View
    {
        $product = Product::findOrFail($slug->product_id);

        // A removed product (ERR-10): when no category takes its visitors, the 410 page offers what was sold next to it.
        if ($product->status === PublicationStatus::Archived) {
            if ($this->productCategories->redirectPath($product, $locale) === null) {
                $request->attributes->set(ResolveContentController::GONE_PRODUCTS, $this->extras->similar($product, $locale));
            }

            abort(410);
        }

        $this->versions->refuse($product, $locale);
        abort_unless($product->status === PublicationStatus::Published && $product->isPublishedIn($locale), 404);

        $slugs = $this->alternates->slugsOf($product);
        $request->attributes->set(ShownContent::REQUEST_ATTRIBUTE, new ShownContent($product, $slugs));
        $url = $this->urls->absolute($slug->slug, $locale);
        $name = (string) $product->translated('name', $locale);
        $descriptionHtml = $product->translated('description', $locale);
        $description = RichText::plain(is_string($descriptionHtml) ? $descriptionHtml : null);
        $description = $description === '' ? null : $description;
        $category = $this->productCategories->trailCategory($product, $locale);
        $trail = $this->jsonLd->trail($locale, $name, $url, $category === null ? [] : [$category]);

        $ratingSummary = $this->reviews->summary($product->id);
        $photosOnly = $this->photoFilter->isOn($request, $locale);
        $reviews = $this->reviews->approved($product->id, $locale, photosOnly: $photosOnly);
        $robots = $this->hasWizardQuery($request, $locale) || $photosOnly ? 'noindex, follow' : 'index, follow';
        // A feed link names its variant: the first HTML and its offer then carry that variant's price (merchant-center.md §2).
        $variant = $this->preselected->for($product, $locale, $request);
        // A product that ships carries the hand-over line, which changes at the cut-off and with the day, so the cached page is kept only that long.
        $dispatch = $product->type === ProductType::Service ? null : $this->dispatchNotice->forLocale($locale, $product);
        $request->attributes->set(PageCacheStore::MAX_AGE_ATTRIBUTE, $dispatch === null ? null : $this->dispatchNotice->secondsUntilChange());

        $withdrawalDays = $product->type->isWithdrawalExempt() || $product->type === ProductType::Service ? null : ($this->returns->withdrawal_days ?? config()->integer('legal.periods.minimum_withdrawal_days'));
        $seo = $this->seo->resolve(SeoTarget::of($product), $locale, 'product', $name, $this->text->descriptions($product, $locale), $robots);

        return view('store.product', [
            'relatedSourceId' => $product->id,
            'alternates' => $this->alternates->for($product, $locale, $slugs),
            'breadcrumbs' => app(BreadcrumbMenus::class)->attach($this->jsonLd->crumbs($trail), 1, $category === null ? [] : $this->productCategories->neighbours($product, $locale), (string) parse_url($url, PHP_URL_PATH)),
            'jsonLd' => $this->jsonLd->product($product, $name, $this->text->short($product, $locale), $url, $trail, $ratingSummary, $reviews, $locale, $seo->faq, $variant, app(ProductQuestionService::class)->published($product->id)),
            'analyticsEvent' => $this->events->viewItem($product, $name),
            'priceBlock' => $this->priceBlock->for($product, $locale, $variant),
            // Only a signed-in group member gets one; such a page is never served from the guest cache (B2B-19).
            'memberPrice' => app(MemberStartingPrice::class)->for($product),
            'ratingSummary' => $ratingSummary,
            'gallery' => $this->extras->gallery($product, $name, $locale),
            'video' => app(ProductVideo::class)->for($product),
            'specifications' => $this->extras->specifications($product),
            'fabricTable' => app(FabricComparison::class)->for($product, $locale),
            'shareShown' => app(AppearanceSettings::class)->product_share_enabled,
            'sectionsFolded' => app(AppearanceSettings::class)->product_sections_folded,
            'deliveryLinks' => $this->extras->deliveryLinks($locale),
            'warrantyLink' => $this->extras->warrantyLink($locale),
            'sku' => $this->extras->sku($product),
            'facts' => app(ProductFacts::class)->for($product, $locale, $variant),
            'colours' => $this->extras->colourSwatches($product, $locale),
            'shippingNote' => app(ProductShippingNote::class)->for($product, $variant, $locale),
            'badges' => $this->extras->badges($product),
            'leadDays' => $product->production_lead_days,
            'leadText' => app(ProductLeadTime::class)->text($product),
            'dispatch' => $dispatch,
            'trustItems' => $this->assurances->trustItems($product, $product->type->requiresDimensions()),
            'unitPrice' => $this->assurances->squareMetrePrice($product, $variant),
            'similar' => $this->extras->similar($product, $locale),
            'guides' => $this->related->chosenGuide($locale, is_numeric($product->curation['guide_page_id'] ?? null) ? (int) $product->curation['guide_page_id'] : null),
            'complementary' => $this->extras->complementary($product, $locale),
            'photosOnly' => $photosOnly,
            'productId' => $product->id,
            'productPublicId' => $product->public_id,
            'brandLink' => app(BrandPages::class)->linkFor($product->brand, $locale),
            'isMadeToMeasure' => $product->type->requiresDimensions(),
            'safetyWarning' => $product->translated('safety_warning', $locale),
            'safetyNotices' => app(ProductSafetyNotices::class)->for($product, $locale),
            'warranty' => $this->extras->warrantyTerms($product),
            'limitations' => app(ProductLimitationText::class)->fill($product->translated('limitations', $locale), $product, $locale),
            'certificates' => app(ProductCertificates::class)->for($product, $locale),
            'descriptionBlocks' => app(ContentBlockData::class)->fill(app(ProductDescriptionBlocks::class)->of($product, $locale), $locale),
            // Goods sold as they are carry the statutory right of withdrawal; its period is stated beside the price (MSF-12).
            'withdrawalDays' => $withdrawalDays,
            // Made-to-measure and standard products are bought through the same island (brief-adaptation.md row 3).
            'isPurchasable' => $this->extras->sellsThroughWizard($product),
            'isSampleSet' => $product->type === ProductType::FabricSample,
            'estimatedDelivery' => $product->type->requiresDimensions() ? $this->estimatedDelivery($locale, (int) $product->production_lead_days) : null,
            'tagline' => $this->text->tagline($product, $locale),
            'shortDescription' => $this->text->short($product, $locale),
            'name' => $name,
            'description' => $description,
            'descriptionHtml' => is_string($descriptionHtml) && $description !== null ? $descriptionHtml : null,
            'faq' => $seo->faq,
            'canonical' => $url,
            // A wizard address (?en=1200&boy=1800, millimetres) is a view of the page, not a page of its own: follow it, never index it (SEO-14).
            'robots' => $robots,
            'seo' => $seo,
            'markdownUrl' => $this->mirror->offers($product, $locale) ? $this->mirror->url($slug->slug, $locale) : null,
        ]);
    }

    private function estimatedDelivery(string $locale, int $leadDays): ?string
    {
        $zone = $this->prices->zone();
        $range = $zone instanceof Zone ? $this->delivery->forUnits(1, $zone->id, leadDays: $leadDays) : null;

        return $range === null ? null : $this->delivery->label($range, $locale);
    }

    private function hasWizardQuery(Request $request, string $locale): bool
    {
        $names = config()->array('wizard.query')[$locale] ?? config()->array('wizard.query')['tr'];

        return array_intersect(array_keys($request->query()), array_values($names)) !== [];
    }
}
