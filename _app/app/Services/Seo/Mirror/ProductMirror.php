<?php

declare(strict_types=1);

namespace App\Services\Seo\Mirror;

use App\Data\Pricing\PriceBreakdown;
use App\Enums\ProductType;
use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Models\Slug;
use App\Services\Content\BrandPages;
use App\Services\Content\RichText;
use App\Services\Localization\LanguageLabel;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\SizeFormatter;
use App\Services\Pricing\PriceDisplay;
use App\Services\Pricing\ShownPriceResolver;
use App\Services\Pricing\StartingPrice;
use App\Services\Questions\ProductQuestionService;
use App\Services\Reviews\RatingAverage;
use App\Services\Reviews\ReviewService;
use App\Services\Routing\ContentUrl;
use App\Services\Seo\BlocksMarkdown;
use App\Services\Seo\MarkdownEscape;
use App\Services\Seo\SeoMetaResolver;
use App\Services\Store\ProductAssurances;
use App\Services\Store\ProductCertificates;
use App\Services\Store\ProductDispatchNotice;
use App\Services\Store\ProductFacts;
use App\Services\Store\ProductLeadTime;
use App\Services\Store\ProductLimitationText;
use App\Services\Store\ProductPageExtras;
use App\Services\Store\ProductSafetyContent;
use App\Services\Store\ProductSafetyNotices;
use App\Services\Store\ProductShippingNote;
use App\Services\Store\ProductText;
use App\Services\Store\ProductVideo;
use App\Services\Store\SampleCatalog;
use App\Settings\GeneralSettings;
use App\Settings\ReturnSettings;
use App\ValueObjects\SeoTarget;
use Illuminate\Support\Carbon;

/**
 * The product mirror (ai-llm.md §2): what a signed-out visitor sees on the page, priced by the same `ShownPriceResolver` as the
 * page, the JSON-LD and the feed (AI-09, SEO-37).
 */
final readonly class ProductMirror
{
    public function __construct(
        private ProductFacts $pageFacts,
        private ProductVideo $videos,
        private MirrorRenderer $renderer,
        private StartingPrice $prices,
        private ShownPriceResolver $shownPrices,
        private PriceDisplay $display,
        private MoneyFormatter $money,
        private SizeFormatter $sizes,
        private ProductPageExtras $extras,
        private ProductText $text,
        private ReturnSettings $returns,
        private SeoMetaResolver $seo,
        private ProductOptionList $options,
        private ProductQuestionService $questions,
        private GeneralSettings $general,
        private ProductAssurances $assurances,
        private ProductDispatchNotice $dispatchNotice,
        private ProductShippingNote $shipping,
        private ProductSafetyNotices $safety,
        private ProductCertificates $certificates,
        private ContentUrl $urls,
        private ReviewService $reviews,
        private BrandPages $brands,
        private ProductSafetyContent $safetyContent,
        private ProductLeadTime $leadTime,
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
                'tagline' => $this->text->tagline($product, $locale),
                'intro' => $this->text->plain($product->translated('short_description', $locale)),
                'vatLabel' => $breakdown instanceof PriceBreakdown && $breakdown->unitNetMinor > 0 ? $this->display->label($this->display->zone(), $product) : null,
                'canonical' => $canonical,
                'category' => $this->category($product, $locale),
                'trail' => $this->trail($product, $locale),
                'facts' => $this->facts($product, $breakdown, $locale),
                'steps' => $product->type->requiresDimensions() ? array_values((array) trans('mirror_rich.order_steps', [], $locale)) : [],
                'assurances' => [...$this->dispatchLine($product, $locale), ...array_map(static fn (array $item): array => ['label' => $item['label'], 'text' => $item['text']], $this->assurances->trustItems($product, $product->type->requiresDimensions()))],
                'delivery' => $this->shipping->for($product, null, $locale),
                'safety' => $this->safetyLines($product, $locale),
                'limitations' => $this->description(app(ProductLimitationText::class)->fill($product->translated('limitations', $locale), $product, $locale)),
                'reviews' => $this->reviewList($product->id, $locale),
                'distribution' => $this->reviews->summary($product->id)['distribution'] ?? [],
                'similar' => array_map(fn (array $card): array => ['name' => $card['name'], 'url' => $this->absolute($card['url'])], $this->extras->similar($product, $locale)),
                'policyLinks' => array_map(fn (array $link): array => ['label' => $link['label'], 'url' => $this->absolute($link['url'])], $this->extras->deliveryLinks($locale)),
                'certificates' => array_column($this->certificates->for($product, $locale), 'name'),
                'description' => $this->description($product->translated('description', $locale)),
                'specifications' => BlocksMarkdown::table($specifications === [] ? [] : [(string) __('mirror.property'), (string) __('mirror.value')], array_map(static fn (string $label, string $value): array => [$label, $value], array_keys($specifications), array_values($specifications))),
                'options' => $product->type === ProductType::FabricSample ? $this->sampleFabrics($product, $locale) : $this->options->of($product, $locale),
                'faq' => $this->seo->faqOf($this->seo->row(SeoTarget::of($product), $locale)),
                'questions' => array_map(fn (array $item): array => ['question' => $this->oneLine($item['question']), 'author' => $this->oneLine($item['author']), 'asked' => $this->day($item['asked'], $locale), 'answered' => $this->day($item['date'], $locale), 'answer' => $this->oneLine($item['answer']), 'edited' => $item['edited']], $this->questions->published($product->id)),
                'answerer' => $this->general->brand_name,
                'contextual' => $contextual,
            ]);
        });
    }

    /**
     * A sample set lists the fabrics its product page offers (ADR-0832), under the same "fabric" heading the listing filters use.
     *
     * @return array<string, list<string>>
     */
    private function sampleFabrics(Product $product, string $locale): array
    {
        $names = array_map(MarkdownEscape::inline(...), array_column(array_filter(app(SampleCatalog::class)->fabrics($locale), static fn (array $fabric): bool => $fabric['set'] === $product->id), 'name'));

        return $names === [] ? [] : [MarkdownEscape::inline((string) __('listing.groups.fabric', [], $locale)) => $names];
    }

    /**
     * A stored UTC day in the shop's time zone, written the way the page writes it for the mirror's language.
     */
    private function day(string $date, string $locale): string
    {
        $day = Carbon::parse($date, 'UTC')->setTimezone($this->general->timezone);
        $day->locale($locale);

        return $day->isoFormat('L');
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
    /**
     * The path above the product title, as the page shows it: the home page, the category, the product.
     */
    private function trail(Product $product, string $locale): string
    {
        $category = $this->category($product, $locale);
        $steps = ['['.$this->general->brand_name.']('.$this->urls->absolute('', $locale).')'];

        if ($category !== null) {
            $steps[] = '['.$category['name'].']('.$category['url'].')';
        }

        $steps[] = (string) $product->translated('name', $locale);

        return implode(' › ', $steps);
    }

    /**
     * The product's first published category with its address in the mirror's language, as the page's trail names it.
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
     * The day an order placed now is handed to the carrier, as the page says it.
     *
     * @return list<array{label: string, text: string}>
     */
    private function dispatchLine(Product $product, string $locale): array
    {
        if ($product->type === ProductType::Service) {
            return [];
        }

        $notice = $this->dispatchNotice->forLocale($locale, $product);

        return [['label' => (string) __('mirror_rich.dispatch', [], $locale), 'text' => (string) __('product_page.dispatch.text', ['date' => $notice['date']], $locale)]];
    }

    /**
     * @return array<string, string>
     */
    private function facts(Product $product, ?PriceBreakdown $breakdown, string $locale): array
    {
        $facts = $this->identity($product, $locale);
        $width = $product->measure('default_width_mm');
        $height = $product->measure('default_height_mm');

        if ($breakdown instanceof PriceBreakdown) {
            $facts[(string) __('mirror.starting_price')] = $this->price($product, $breakdown, $locale);

            if ($width !== null && $height !== null) {
                $facts[(string) __('mirror.default_size')] = $this->sizes->centimetreSize($width, $height, $locale);
            }

        }

        // The facts under the pictures of the page, with the stock state worded as the page words it (in stock, low stock, out of stock).
        foreach ($this->pageFacts->for($product, $locale) as $fact) {
            if ($fact['key'] !== 'availability' || $breakdown instanceof PriceBreakdown) {
                $facts[$fact['label']] = $fact['value'];
            }
        }

        $leadText = $this->leadTime->text($product);

        if ($leadText !== null) {
            $facts[(string) __('mirror.lead_time')] = (string) __('mirror.business_days', ['count' => $leadText]);
        }

        $video = $this->videos->for($product);

        if ($video !== null) {
            $facts[(string) __('mirror.video')] = $video['watch'];
        }

        foreach ($this->videos->helpLinks($product) as $key => $address) {
            $facts[(string) __("mirror.{$key}_video")] = $address;
        }

        if ($product->type === ProductType::MadeToMeasure) {
            $facts[(string) __('mirror.withdrawal')] = (string) __('mirror.withdrawal_exempt');
        } elseif ($this->returns->withdrawal_days !== null) {
            $facts[(string) __('mirror.withdrawal')] = (string) __('mirror.withdrawal_days', ['count' => $this->returns->withdrawal_days]);
        }

        return $facts;
    }

    /**
     * The stock code, the brand and the customer rating the page prints above its facts; each is left out when the product has none.
     *
     * @return array<string, string>
     */
    private function identity(Product $product, string $locale): array
    {
        $facts = [];
        $sku = $this->extras->sku($product);

        if ($sku !== null && $sku !== '') {
            $facts[(string) __('product_page.sku')] = $sku;
        }

        $brand = trim((string) $product->brand);

        if ($brand !== '') {
            $link = $this->brands->linkFor($brand, $locale);
            $facts[trim((string) __('store.brands.by'), " :\u{a0}\u{202f}")] = $link === null ? $brand : '['.$brand.']('.$this->absolute($link['path']).')';
        }

        $summary = $this->reviews->summary($product->id);

        if ($summary !== null) {
            $facts[(string) __('product_page.facts.rating_label')] = (string) __('product_page.facts.rating', ['average' => RatingAverage::display($summary['average'], $locale), 'count' => $summary['count']]);
        }

        return $facts;
    }

    /**
     * The safety block as the page prints it: the manufacturer, the responsible operator, the product's own warning and the notices its data triggers.
     *
     * @return list<string>
     */
    private function safetyLines(Product $product, string $locale): array
    {
        $warning = $product->translated('safety_warning', $locale);
        $content = $this->safetyContent->for(is_string($warning) ? $warning : null, $this->safety->for($product, $locale));

        if ($content === null) {
            return [];
        }

        $lines = [];

        foreach (['manufacturer' => 'safety_manufacturer', 'operator' => 'safety_operator'] as $key => $label) {
            if ($content[$key] !== '') {
                $lines[] = __('eu_obligations.'.$label).': '.$this->oneLine($content[$key]);
            }
        }

        if ($content['warning'] !== '') {
            $lines[] = __('eu_obligations.safety_warning').': '.$this->oneLine(RichText::plain($content['warning']));
        }

        return [...$lines, ...array_map(static fn (array $notice): string => $notice['text'], $content['notices'])];
    }

    /**
     * The approved reviews the page lists first, as the page shows them: the author, the day, the language when it is not the
     * page's, the chosen options of the order line, the photos and the shop's reply.
     *
     * @return list<array{rating: int, title: string|null, body: string|null, author: string, date: string, language: string|null, choices: list<string>, reply: string|null, edited: bool, photos: list<array{alt: string, url: string}>}>
     */
    private function reviewList(int $productId, string $locale): array
    {
        return array_map(function (array $review) use ($locale): array {
            $day = Carbon::parse($review['date'], 'UTC')->setTimezone($this->general->timezone);
            $day->locale($locale);

            return [
                'rating' => $review['rating'],
                'title' => $review['title'] === null ? null : $this->oneLine($review['title']),
                'body' => $review['body'] === null ? null : $this->oneLine($review['body']),
                'author' => $this->oneLine($review['author']),
                'date' => $day->isoFormat('L'),
                'language' => $review['locale'] === $locale ? null : LanguageLabel::of($review['locale'], $locale),
                'choices' => array_map(fn (string $choice): string => $this->oneLine($choice), $review['choices']),
                'reply' => $review['reply'] === null ? null : $this->oneLine($review['reply']),
                'edited' => $review['edited'],
                'photos' => array_map(fn (string $fileName, int $index): array => ['alt' => $this->oneLine($review['author']).' · '.($index + 1), 'url' => $this->absolute(route('review.photo', ['fileName' => $fileName], false))], $review['photos'], array_keys($review['photos'])),
            ];
        }, $this->reviews->approved($productId, $locale));
    }

    /**
     * A path on this site written with the site address, as every other link of a mirror is.
     */
    private function absolute(string $url): string
    {
        return str_starts_with($url, '/') ? rtrim($this->general->site_url, '/').$url : $url;
    }

    private function oneLine(string $text): string
    {
        return MarkdownEscape::inline(trim((string) preg_replace('/\s+/u', ' ', $text)));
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
