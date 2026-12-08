<?php

declare(strict_types=1);

namespace App\Services\Seo\Mirror;

use App\Data\Pricing\PriceBreakdown;
use App\Enums\ProductType;
use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Models\Slug;
use App\Services\Content\RichText;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\SizeFormatter;
use App\Services\Pricing\PriceDisplay;
use App\Services\Pricing\ProductAvailability;
use App\Services\Pricing\ShownPriceResolver;
use App\Services\Pricing\StartingPrice;
use App\Services\Questions\ProductQuestionService;
use App\Services\Routing\ContentUrl;
use App\Services\Seo\BlocksMarkdown;
use App\Services\Seo\SeoMetaResolver;
use App\Services\Store\ProductAssurances;
use App\Services\Store\ProductCertificates;
use App\Services\Store\ProductPageExtras;
use App\Services\Store\ProductSafetyNotices;
use App\Services\Store\ProductShippingNote;
use App\Services\Store\ProductText;
use App\Settings\GeneralSettings;
use App\Settings\ReturnSettings;
use App\ValueObjects\SeoTarget;

/**
 * The product mirror (ai-llm.md §2): what a signed-out visitor sees on the page, priced by the same `ShownPriceResolver` as the
 * page, the JSON-LD and the feed (AI-09, SEO-37).
 */
final readonly class ProductMirror
{
    public function __construct(
        private MirrorRenderer $renderer,
        private StartingPrice $prices,
        private ShownPriceResolver $shownPrices,
        private PriceDisplay $display,
        private MoneyFormatter $money,
        private SizeFormatter $sizes,
        private ProductAvailability $availability,
        private ProductPageExtras $extras,
        private ProductText $text,
        private ReturnSettings $returns,
        private SeoMetaResolver $seo,
        private ProductOptionList $options,
        private ProductQuestionService $questions,
        private GeneralSettings $general,
        private ProductAssurances $assurances,
        private ProductShippingNote $shipping,
        private ProductSafetyNotices $safety,
        private ProductCertificates $certificates,
        private ContentUrl $urls,
    ) {}

    /**
     * @param  list<array{name: string, url: string}>  $contextual  the related pages of the product (ADR-0789)
     */
    public function render(Product $product, string $locale, string $canonical, array $contextual = []): string
    {
        return $this->renderer->inLocale($locale, function () use ($product, $locale, $canonical, $contextual): string {
            $breakdown = $this->prices->for($product);
            $specifications = $this->extras->specifications($product);

            return $this->renderer->render('product', $locale, [
                'name' => (string) $product->translated('name', $locale),
                'intro' => $this->text->plain($product->translated('short_description', $locale)),
                'vatLabel' => $breakdown instanceof PriceBreakdown ? $this->display->label($this->display->zone(), $product) : null,
                'canonical' => $canonical,
                'category' => $this->category($product, $locale),
                'facts' => $this->facts($product, $breakdown, $locale),
                'steps' => $product->type->requiresDimensions() ? array_values((array) trans('mirror_rich.order_steps', [], $locale)) : [],
                'assurances' => array_map(static fn (array $item): array => ['label' => $item['label'], 'text' => $item['text']], $this->assurances->trustItems($product, $product->type->requiresDimensions(), $product->type->isWithdrawalExempt() || $product->type === ProductType::Service ? null : ($this->returns->withdrawal_days ?? config()->integer('legal.periods.minimum_withdrawal_days')))),
                'delivery' => $this->shipping->for($product, null, $locale),
                'safety' => array_map(static fn (array $notice): string => $notice['text'], $this->safety->for($product, $locale)),
                'certificates' => array_column($this->certificates->for($product, $locale), 'name'),
                'description' => $this->description($product->translated('description', $locale)),
                'specifications' => BlocksMarkdown::table($specifications === [] ? [] : [(string) __('mirror.property'), (string) __('mirror.value')], array_map(static fn (string $label, string $value): array => [$label, $value], array_keys($specifications), array_values($specifications))),
                'options' => $this->options->of($product, $locale),
                'faq' => $this->seo->faqOf($this->seo->row(SeoTarget::of($product), $locale)),
                'questions' => array_map(fn (array $item): array => ['question' => $this->oneLine($item['question']), 'answer' => $this->oneLine($item['answer']), 'edited' => $item['edited']], $this->questions->published($product->id)),
                'answerer' => $this->general->brand_name,
                'contextual' => $contextual,
            ]);
        });
    }

    /**
     * What changes in the questions part: any publish, edit, redaction, rejection or reordering by votes.
     */
    public function questionContext(int $productId): string
    {
        return hash('xxh3', json_encode($this->questions->published($productId), JSON_THROW_ON_ERROR));
    }

    /**
     * The price as the page prints it: the discount, the zone's VAT display and currency.
     */
    public function price(Product $product, PriceBreakdown $breakdown, string $locale): string
    {
        $zone = $this->display->zone();

        return $this->money->format($this->display->money($this->shownPrices->forBreakdown($product, $breakdown, $zone)->priceMinor, $zone), $locale);
    }

    /**
     * The first published category the product sits in, with the address of its page.
     *
     * @return array{name: string, url: string}|null
     */
    private function category(Product $product, string $locale): ?array
    {
        $category = $product->categories()->where('status', PublicationStatus::Published)->orderBy('categories.id')->first();

        if ($category === null) {
            return null;
        }

        $slug = Slug::query()->where('category_id', $category->id)->where('locale', $locale)->value('slug');
        $name = $category->translated('name', $locale);

        return is_string($slug) && is_string($name) ? ['name' => $name, 'url' => $this->urls->absolute($slug, $locale)] : null;
    }

    /**
     * @return array<string, string>
     */
    private function facts(Product $product, ?PriceBreakdown $breakdown, string $locale): array
    {
        $facts = [];
        $width = $product->measure('default_width_mm');
        $height = $product->measure('default_height_mm');

        if ($breakdown instanceof PriceBreakdown) {
            $facts[(string) __('mirror.starting_price')] = $this->price($product, $breakdown, $locale);

            if ($width !== null && $height !== null) {
                $facts[(string) __('mirror.default_size')] = $this->sizes->centimetreSize($width, $height, $locale);
            }

            $facts[(string) __('mirror.availability')] = (string) __($this->availability->isInStock($product) ? 'mirror.in_stock' : 'mirror.out_of_stock');
        }

        if ($product->production_lead_days !== null && $product->production_lead_days > 0) {
            $facts[(string) __('mirror.lead_time')] = (string) __('mirror.business_days', ['count' => $product->production_lead_days]);
        }

        if ($product->type === ProductType::MadeToMeasure) {
            $facts[(string) __('mirror.withdrawal')] = (string) __('mirror.withdrawal_exempt');
        } elseif ($this->returns->withdrawal_days !== null) {
            $facts[(string) __('mirror.withdrawal')] = (string) __('mirror.withdrawal_days', ['count' => $this->returns->withdrawal_days]);
        }

        return $facts;
    }

    private function oneLine(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * The long description keeps its paragraphs, list lines and links (Markdown), so the mirror reads like the page.
     */
    private function description(mixed $html): ?string
    {
        $markdown = is_string($html) ? RichText::markdown($html, $this->general->site_url, true) : '';

        return $markdown === '' ? null : $markdown;
    }
}
