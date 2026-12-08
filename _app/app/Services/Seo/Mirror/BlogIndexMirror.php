<?php

declare(strict_types=1);

namespace App\Services\Seo\Mirror;

use App\Services\Content\PublishedPosts;
use App\Services\Localization\ShopClock;
use App\Services\Seo\SeoMetaResolver;
use App\Services\Store\ProductText;
use App\ValueObjects\SeoTarget;

/**
 * The mirror of the blog index (AI-01): the introduction, the topics and every published post of the language, newest first, each
 * with its date, reading time, topic and excerpt, linking its own mirror when it answers.
 */
final readonly class BlogIndexMirror
{
    public function __construct(private MirrorRenderer $renderer, private PublishedPosts $posts, private SeoMetaResolver $seo, private ShopClock $clock, private ProductText $text) {}

    /**
     * @param  \Closure(string): string  $linkTo  the address of a post by its slug: its mirror when it answers, its page otherwise
     */
    public function render(string $locale, string $canonical, \Closure $linkTo): string
    {
        return $this->renderer->inLocale($locale, function () use ($locale, $canonical, $linkTo): string {
            $row = $this->seo->row(SeoTarget::route(SeoTarget::ROUTE_BLOG_INDEX), $locale);
            $summary = trim((string) $row?->meta_description) !== '' ? trim((string) $row?->meta_description) : (string) __('store.blog.intro');
            $topics = array_values($this->posts->topics($locale));
            $lines = [];

            foreach ($this->posts->latest($locale, config()->integer('seo.mirror.list_limit')) as $post) {
                $slug = basename(rtrim($post['url'], '/'));
                $meta = array_filter([
                    $post['date'] === null ? '' : $this->clock->displayDate($post['date']),
                    $post['minutes'] === null ? '' : (string) __('store.blog.minutes', ['count' => $post['minutes']]),
                    $post['category'] ?? '',
                ], static fn (string $part): bool => $part !== '');
                $excerpt = $this->text->plain($post['excerpt']);
                $lines[] = '['.$post['title'].']('.$linkTo($slug).')'.($meta === [] ? '' : ' — '.implode(' · ', $meta)).($excerpt === null ? '' : "\n  ".$excerpt);
            }

            return $this->renderer->render('sections', $locale, [
                'title' => (string) __('store.blog.title'),
                'summary' => $summary,
                'canonical' => $canonical,
                'facts' => array_filter([
                    (string) __('mirror_pages.post_count') => (string) count($lines),
                    (string) __('mirror_pages.topics') => implode(', ', $topics),
                ], static fn (string $value): bool => $value !== '' && $value !== '0'),
                'sections' => SectionList::of([[(string) __('mirror_pages.blog_posts'), $lines === [] ? (string) __('store.blog.empty') : null, $lines]]),
                'withContact' => true,
            ]);
        });
    }
}
