<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Services\Routing\StorePages;
use App\Services\Seo\StoreHead;
use App\Services\Store\ProductText;
use App\Settings\GeneralSettings;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * The blog feed of one language (spec 093, RSS 2.0): the newest published posts with their title, address, date, excerpt, categories and
 * the shop's team as author. Only the excerpt is in the feed, never the post, so the text is not copied wholesale. The feed address of a
 * language is `config/urls.php` `blog_feed_path`.
 *
 * @phpstan-type Feed array{body: string, modified: CarbonInterface|null}
 */
final readonly class BlogFeed
{
    public function __construct(private PublishedPosts $posts, private BlogCategoryPages $categories, private BlogPageTexts $texts, private StorePages $pages, private GeneralSettings $general, private StoreHead $head, private ProductText $text) {}

    /**
     * The address of the feed in the language.
     */
    public function url(string $locale): string
    {
        $prefix = $locale === config()->string('store_pages.default_locale') ? '' : '/'.$locale;

        return rtrim($this->general->site_url, '/').$prefix.config()->string('urls.blog_feed_path');
    }

    /**
     * @return Feed
     */
    public function build(string $locale): array
    {
        $site = rtrim($this->general->site_url, '/');
        $items = $this->posts->latest($locale, config()->integer('blog.feed_items'));
        $blogUrl = $site.$this->pages->path('blog', $locale);
        $intro = $this->texts->for($locale)['intro'] ?? (string) __('store.blog.intro', [], $locale);
        $title = trim($this->general->brand_name.' '.(string) __('store.blog.title', [], $locale));
        $modified = $items === [] || $items[0]['date'] === null ? null : $items[0]['date'];
        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:dc="http://purl.org/dc/elements/1.1/">',
            '<channel>',
            '<title>'.$this->escape($title).'</title>',
            '<link>'.$this->escape($blogUrl).'</link>',
            '<description>'.$this->escape($intro).'</description>',
            '<language>'.$this->escape($this->head->languageTag($locale)).'</language>',
            '<atom:link href="'.$this->escape($this->url($locale)).'" rel="self" type="application/rss+xml"/>',
        ];

        if ($modified instanceof CarbonInterface) {
            $lines[] = '<lastBuildDate>'.$modified->copy()->utc()->toRfc7231String().'</lastBuildDate>';
        }

        foreach ($items as $item) {
            $url = $site.$item['url'];
            $lines[] = '<item>';
            $lines[] = '<title>'.$this->escape($item['title']).'</title>';
            $lines[] = '<link>'.$this->escape($url).'</link>';
            $lines[] = '<guid isPermaLink="true">'.$this->escape($url).'</guid>';

            if ($item['date'] instanceof Carbon) {
                $lines[] = '<pubDate>'.$item['date']->copy()->utc()->toRfc7231String().'</pubDate>';
            }

            $lines[] = '<dc:creator>'.$this->escape($item['author']).'</dc:creator>';

            foreach ($this->categories->ofPost($this->posts->idOf($item['url'], $locale), $locale) as $category) {
                $lines[] = '<category>'.$this->escape($category['name']).'</category>';
            }

            $excerpt = $this->text->plain($item['excerpt']);

            if ($excerpt !== null) {
                $lines[] = '<description>'.$this->escape($excerpt).'</description>';
            }

            $lines[] = '</item>';
        }

        $lines[] = '</channel>';
        $lines[] = '</rss>';

        return ['body' => implode("\n", $lines)."\n", 'modified' => $modified];
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
