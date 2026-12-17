<?php

declare(strict_types=1);

namespace App\Services\Seo\Mirror;

use App\Services\Content\BlogCategoryPages;
use App\Services\Content\BlogPageTexts;
use App\Services\Content\PublishedPosts;
use App\Services\Content\RichTextOutline;
use App\Services\Localization\ShopClock;
use App\Services\Store\ProductText;
use App\Settings\GeneralSettings;

/**
 * The mirror of the blog index (AI-01): the introduction, the categories, every published post of the language, newest first, each
 * with its date, reading time, category and excerpt, linking its own mirror when it answers, the trust block the page shows and its guide
 * below the list (ADR-0824), under the guide's own heading with the text's headings one level below it.
 */
final readonly class BlogIndexMirror
{
    public function __construct(private MirrorRenderer $renderer, private PublishedPosts $posts, private ShopClock $clock, private ProductText $text, private BlogCategoryPages $categories, private BlogPageTexts $texts, private RichTextMarkdown $markdown, private GeneralSettings $general) {}

    /**
     * @param  \Closure(string): string  $linkTo  the address of a post by its slug: its mirror when it answers, its page otherwise
     * @param  \Closure(string): string  $categoryLinkTo  the same for a category page
     */
    public function render(string $locale, string $canonical, \Closure $linkTo, \Closure $categoryLinkTo): string
    {
        return $this->renderer->inLocale($locale, function () use ($locale, $canonical, $linkTo, $categoryLinkTo): string {
            $texts = $this->texts->for($locale);
            $summary = $texts['intro'] ?? (string) __('store.blog.intro');
            $categories = $this->categories->cards($locale);
            $lines = [];

            foreach ($this->posts->latest($locale, config()->integer('seo.mirror.list_limit')) as $post) {
                $slug = basename(rtrim($post['url'], '/'));
                $meta = array_filter([
                    $post['date'] === null ? '' : $this->clock->displayDate($post['date']),
                    $post['updated'] === null ? '' : (string) __('blog.updated', ['date' => $this->clock->displayDate($post['updated'])]),
                    $post['minutes'] === null ? '' : (string) __('store.blog.minutes', ['count' => $post['minutes']]),
                    $post['category'] ?? '',
                ], static fn (string $part): bool => $part !== '');
                $excerpt = $this->text->plain($post['excerpt']);
                $lines[] = '['.$post['title'].']('.$linkTo($slug).')'.($meta === [] ? '' : ' — '.implode(' · ', $meta)).($excerpt === null ? '' : "\n  ".$excerpt);
            }

            return $this->renderer->render('sections', $locale, [
                'title' => (string) __('store.blog.heading'),
                'summary' => $summary,
                'canonical' => $canonical,
                'facts' => array_filter([
                    (string) __('mirror_pages.post_count') => (string) count($lines),
                    (string) __('mirror_pages.topics') => implode(', ', array_column($categories, 'name')),
                ], static fn (string $value): bool => $value !== '' && $value !== '0'),
                'sections' => SectionList::of(array_values(array_filter([
                    $categories === [] ? null : [(string) __('blog.topics'), null, array_map(fn (array $card): string => '['.$card['title'].']('.$categoryLinkTo(basename(rtrim($card['path'], '/'))).')'.($card['summary'] === null || trim($card['summary']) === '' ? '' : ' — '.trim($card['summary'])), $categories)],
                    [(string) __('mirror_pages.blog_posts'), $lines === [] ? (string) __('store.blog.empty') : null, $lines],
                    $texts['trust_text'] === null ? null : [$texts['trust_title'] ?? (string) __('blog.trust'), $texts['trust_text'], []],
                    $texts['lower_text'] === null ? null : [(string) __('store.blog.guide_title'), $this->markdown->convert(RichTextOutline::of($texts['lower_text'])['html'], $this->general->site_url), []],
                ]))),
                'withContact' => true,
            ]);
        });
    }
}
