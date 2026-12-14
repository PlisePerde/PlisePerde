<?php

declare(strict_types=1);

namespace App\Services\Seo\Mirror;

use App\Models\BlogCategory;
use App\Models\Page;
use App\Services\Content\BlogCategoryPages;
use App\Services\Content\PageBlocks;
use App\Services\Content\PublishedPosts;
use App\Services\Content\RichText;
use App\Services\Localization\ShopClock;
use App\Services\Routing\ContentUrl;
use App\Services\Seo\BlocksMarkdown;
use App\Services\Seo\SeoMetaResolver;
use App\Services\Store\ProductText;
use App\Settings\GeneralSettings;
use App\ValueObjects\SeoTarget;

/**
 * The mirror of a blog category page (`/kategori/genel.md`, ADR-0803, AI-01): the category's text, the posts it holds with their date,
 * reading time and excerpt, and the other categories, each linked to its own mirror when it answers.
 */
final readonly class BlogCategoryMirror
{
    public function __construct(private MirrorRenderer $renderer, private BlogCategoryPages $categories, private PublishedPosts $posts, private SeoMetaResolver $seo, private ShopClock $clock, private ProductText $text, private GeneralSettings $general, private ContentUrl $urls) {}

    /**
     * @param  \Closure(string): string  $linkTo  the address of a post by its slug: its mirror when it answers, its page otherwise
     * @param  \Closure(string): string  $categoryLinkTo  the same for a category page
     */
    public function render(Page $page, BlogCategory $category, string $locale, string $canonical, \Closure $linkTo, \Closure $categoryLinkTo): string
    {
        return $this->renderer->inLocale($locale, function () use ($page, $category, $locale, $canonical, $linkTo, $categoryLinkTo): string {
            $translation = $page->translation($locale);
            $blocks = (array) ($translation?->content_blocks['blocks'] ?? []);
            $summary = trim((string) preg_replace('/\s+/u', ' ', (string) $translation?->summary));
            $body = BlocksMarkdown::render(BlocksMarkdown::withoutFaq($blocks));
            $lines = [];

            foreach ($this->posts->ofIds($this->categories->postIds($category, $locale), $locale, 1, config()->integer('seo.mirror.list_limit')) as $post) {
                $meta = array_filter([
                    $post['date'] === null ? '' : $this->clock->displayDate($post['date']),
                    $post['updated'] === null ? '' : (string) __('blog.updated', ['date' => $this->clock->displayDate($post['updated'])]),
                    $post['minutes'] === null ? '' : (string) __('store.blog.minutes', ['count' => $post['minutes']]),
                ], static fn (string $part): bool => $part !== '');
                $excerpt = $this->text->plain($post['excerpt']);
                $lines[] = '- ['.$post['title'].']('.$linkTo(basename(rtrim($post['url'], '/'))).')'.($meta === [] ? '' : ' — '.implode(' · ', $meta)).($excerpt === null ? '' : "\n  ".$excerpt);
            }

            if ($lines !== []) {
                $body .= "\n\n## ".(string) __('blog.posts_of', ['category' => (string) $translation?->title])."\n\n".implode("\n", $lines);
            }

            $others = $this->categories->others($category, $locale);

            if ($others !== []) {
                $body .= "\n\n## ".(string) __('blog.other_categories')."\n\n"
                    .implode("\n", array_map(static fn (array $link): string => '- ['.$link['title'].']('.$categoryLinkTo(basename(rtrim($link['path'], '/'))).')', $others));
            }

            return $this->renderer->render('article', $locale, [
                'title' => (string) $translation?->title,
                'summary' => $summary === '' ? null : $summary,
                'canonical' => $canonical,
                'trail' => $this->trail((string) $translation?->title, $locale),
                'facts' => [(string) __('mirror_pages.post_count') => (string) $this->categories->postCount($category, $locale)],
                'body' => $body,
                'faq' => array_map(static fn (array $item): array => ['question' => $item['question'], 'answer' => RichText::plain($item['answer'])], [...PageBlocks::faqItems(['blocks' => $blocks]), ...$this->seo->faqOf($this->seo->row(SeoTarget::of($page), $locale))]),
                'related' => [],
            ]);
        });
    }

    /**
     * The path above the category title: the home page, the blog index, the category.
     */
    private function trail(string $title, string $locale): string
    {
        $blog = $this->categories->blogCrumb($locale);

        return implode(' › ', ['['.$this->general->brand_name.']('.$this->urls->absolute('', $locale).')', '['.$blog['name'].']('.$blog['url'].')', $title]);
    }
}
