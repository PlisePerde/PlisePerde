<?php

declare(strict_types=1);

namespace App\Services\Seo\Panel;

use App\Data\Pricing\PriceBreakdown;
use App\Models\Media;
use App\Models\Product;
use App\Models\SeoMetadata;
use App\Services\Localization\MoneyFormatter;
use App\Services\Pricing\PriceDisplay;
use App\Services\Pricing\ProductAvailability;
use App\Services\Pricing\ShownPriceResolver;
use App\Services\Pricing\StartingPrice;
use App\Services\Seo\FocusKeywordAnalyzer;
use App\Services\Seo\FoldedText;
use App\Services\Seo\SerpTitleWidth;
use App\Settings\GeneralSettings;
use App\ValueObjects\SeoTarget;

/**
 * What the SEO tab tells the editor while typing: where a value comes from (§2.2), whether its length fits (SEO-09, SEO-10),
 * whether another page already carries the same title (SEO-05) and the price and stock line a search result of a product can show
 * (§3.1). Nothing here blocks a save.
 */
final readonly class SeoFieldAdvice
{
    private const int SHARE_MIN_WIDTH = 1200;

    private const int SHARE_MIN_HEIGHT = 630;

    /** Characters of a description a phone search result shows before it is cut. */
    private const int MOBILE_DESCRIPTION_LIMIT = 120;

    public function __construct(private SerpTitleWidth $width, private StartingPrice $prices, private ShownPriceResolver $shownPrices, private ProductAvailability $availability, private PriceDisplay $display, private MoneyFormatter $money) {}

    public function titleHint(string $title, string $locale = 'tr'): string
    {
        $hint = $this->source($title).' · '.__('seo_panel.title_width', ['count' => mb_strlen($title), 'max' => FocusKeywordAnalyzer::TITLE_MAX, 'pixels' => $this->width->pixels($title), 'max_pixels' => $this->width->maxPixels()]);

        return $this->holdsBrand($title, $locale) ? $hint.' · '.__('seo_panel.title_has_brand') : $hint;
    }

    /**
     * A typed title that spells the brand goes stale when the brand or the title template changes (TD-130): the template adds it.
     */
    private function holdsBrand(string $title, string $locale): bool
    {
        $brand = trim(app(GeneralSettings::class)->brand_name);

        return $brand !== '' && trim($title) !== '' && str_contains(FoldedText::of($title, $locale), FoldedText::of($brand, $locale));
    }

    /**
     * The title a page ends up with (typed or from the template) repeats its own heading word for word (SEO-05a), so the search result
     * tells nothing the page does not.
     */
    public function repeatsHeading(string $shownTitle, string $heading, string $locale): bool
    {
        return trim($heading) !== '' && FoldedText::of(trim($shownTitle), $locale) === FoldedText::of(trim($heading), $locale);
    }

    public function descriptionHint(string $description): string
    {
        return $this->source($description).' · '.__('seo_panel.title_width', ['count' => mb_strlen($description), 'max' => FocusKeywordAnalyzer::DESCRIPTION_MAX, 'pixels' => $this->width->descriptionPixels($description), 'max_pixels' => $this->width->descriptionMaxPixels()]);
    }

    /**
     * Gray while the field is empty (the template applies), green inside the target range and the result's width (SEO-11a), otherwise a warning.
     */
    public function descriptionColor(string $description): string
    {
        $length = mb_strlen(trim($description));

        return match (true) {
            $length === 0 => 'gray',
            $length >= FocusKeywordAnalyzer::DESCRIPTION_MIN && $length <= FocusKeywordAnalyzer::DESCRIPTION_MAX && $this->width->descriptionFits(trim($description)) => 'success',
            default => 'warning',
        };
    }

    /**
     * Another page of the same language already uses this meta title.
     */
    public function titleTaken(string $title, string $locale, SeoTarget $own): bool
    {
        return $this->usedElsewhere('meta_title', $title, $locale, $own);
    }

    /**
     * Another page of the same language already targets this focus keyword (§3.2 check 7, keyword cannibalisation).
     */
    public function keywordTaken(string $keyword, string $locale, SeoTarget $own): bool
    {
        return $this->usedElsewhere('focus_keyword', $keyword, $locale, $own);
    }

    /**
     * Compared with the language's own case rules, so "IŞIK" and "ışık" are one text in Turkish.
     */
    private function usedElsewhere(string $column, string $value, string $locale, SeoTarget $own): bool
    {
        $folded = FoldedText::of(trim($value), $locale);

        if ($folded === '') {
            return false;
        }

        return SeoMetadata::query()->where('locale', $locale)->whereNotNull($column)
            ->where(static fn ($other) => $other->whereNull($own->column)->orWhere($own->column, '<>', $own->value))
            ->pluck($column)
            ->contains(static fn (mixed $other): bool => FoldedText::of(trim((string) $other), $locale) === $folded);
    }

    public function mobileDescription(?string $description): ?string
    {
        if ($description === null || mb_strlen($description) <= self::MOBILE_DESCRIPTION_LIMIT) {
            return $description;
        }

        return rtrim(mb_substr($description, 0, self::MOBILE_DESCRIPTION_LIMIT - 1)).'…';
    }

    /**
     * A chosen share picture smaller than the recommended 1200×630 is accepted with a warning (SEO-29).
     */
    public function shareImageTooSmall(mixed $mediaId): bool
    {
        $media = is_numeric($mediaId) ? Media::query()->find((int) $mediaId) : null;
        $size = $media instanceof Media && is_file($media->getPath()) ? getimagesize($media->getPath()) : false;

        return $size !== false && ($size[0] < self::SHARE_MIN_WIDTH || $size[1] < self::SHARE_MIN_HEIGHT);
    }

    /**
     * The price and stock a product result can show, from the same services as the page and its JSON-LD; null without a price.
     */
    public function productLine(Product $product, string $locale): ?string
    {
        $breakdown = $this->prices->for($product);

        if (! $breakdown instanceof PriceBreakdown) {
            return null;
        }

        $zone = $this->display->zone();
        $money = $this->money->format($this->display->money($this->shownPrices->forNet($product, $breakdown->unitNetMinor, $zone)->priceMinor, $zone), $locale);

        return $money.' · '.__($this->availability->isInStock($product) ? 'seo_panel.in_stock' : 'seo_panel.out_of_stock');
    }

    private function source(string $value): string
    {
        return (string) __(trim($value) === '' ? 'seo_panel.source_template' : 'seo_panel.source_custom');
    }
}
