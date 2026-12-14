<?php

declare(strict_types=1);

namespace App\Services\Seo\Mirror;

use App\Models\Brand;
use App\Models\Page;
use App\Services\Content\BrandPages;
use App\Services\Content\PageBlocks;
use App\Services\Content\RichText;
use App\Services\Routing\ContentUrl;
use App\Services\Search\SearchProductCards;
use App\Services\Seo\BlocksMarkdown;
use App\Services\Seo\SeoMetaResolver;
use App\Settings\GeneralSettings;
use App\ValueObjects\SeoTarget;

/**
 * The mirror of a brand page (`/marka/fenetre.md`, ADR-0777, AI-01): the brand's text, its published products and the other brands,
 * each linked to its own mirror when it answers.
 */
final readonly class BrandMirror
{
    public function __construct(private MirrorRenderer $renderer, private BrandPages $brands, private SearchProductCards $products, private SeoMetaResolver $seo, private GeneralSettings $general, private ContentUrl $urls) {}

    /**
     * @param  \Closure(string): string  $linkTo  the address of a product by its slug: its mirror when it answers, its page otherwise
     * @param  \Closure(string): string  $brandLinkTo  the same for a brand page
     */
    public function render(Page $page, Brand $brand, string $locale, string $canonical, \Closure $linkTo, \Closure $brandLinkTo): string
    {
        return $this->renderer->inLocale($locale, function () use ($page, $brand, $locale, $canonical, $linkTo, $brandLinkTo): string {
            $translation = $page->translation($locale);
            $blocks = (array) ($translation?->content_blocks['blocks'] ?? []);
            $summary = trim((string) preg_replace('/\s+/u', ' ', (string) $translation?->summary));
            $items = $this->products->for($this->brands->productIds($brand), $locale);
            $body = BlocksMarkdown::render(BlocksMarkdown::withoutFaq($blocks));

            if ($items !== []) {
                $body .= "\n\n## ".(string) __('store.brands.products', ['brand' => $brand->name, 'count' => count($items)])."\n\n"
                    .implode("\n", array_map(static fn ($item): string => '- ['.$item->name.']('.$linkTo(basename(rtrim((string) $item->url, '/'))).')', $items));
            }

            $others = $this->brands->others($brand, $locale);

            if ($others !== []) {
                $body .= "\n\n## ".(string) __('mirror_pages.other_brands')."\n\n"
                    .implode("\n", array_map(static fn (array $link): string => '- ['.$link['title'].']('.$brandLinkTo(basename(rtrim($link['path'], '/'))).')', $others));
            }

            return $this->renderer->render('article', $locale, [
                'title' => (string) $translation?->title,
                'summary' => $summary === '' ? null : $summary,
                'canonical' => $canonical,
                'trail' => $this->trail((string) $translation?->title, $locale),
                'facts' => [],
                'body' => $body,
                'faq' => array_map(static fn (array $item): array => ['question' => $item['question'], 'answer' => RichText::plain($item['answer'])], [...PageBlocks::faqItems(['blocks' => $blocks]), ...$this->seo->faqOf($this->seo->row(SeoTarget::of($page), $locale))]),
                'related' => [],
            ]);
        });
    }

    /**
     * The path above the brand title: the home page, the brands page when it is published, the brand.
     */
    private function trail(string $title, string $locale): string
    {
        $steps = ['['.$this->general->brand_name.']('.$this->urls->absolute('', $locale).')'];
        $hub = $this->brands->hubCrumb($locale);

        if ($hub !== null) {
            $steps[] = '['.$hub['name'].']('.$hub['url'].')';
        }

        $steps[] = $title;

        return implode(' › ', $steps);
    }
}
