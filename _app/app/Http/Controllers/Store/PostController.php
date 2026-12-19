<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Contracts\ContentTypePage;
use App\Enums\PublicationStatus;
use App\Models\Post;
use App\Models\PostTranslation;
use App\Models\Slug;
use App\Services\Content\BlogCategoryPages;
use App\Services\Content\BlogPageTexts;
use App\Services\Content\ContentBlockData;
use App\Services\Content\HeadingAnchors;
use App\Services\Content\PageBlocks;
use App\Services\Content\PostCovers;
use App\Services\Content\PublishedPosts;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\StorePages;
use App\Services\Seo\ContentAlternates;
use App\Services\Seo\HowToSteps;
use App\Services\Seo\JsonLdBuilder;
use App\Services\Seo\MarkdownMirror;
use App\Services\Seo\RelatedLinks;
use App\Services\Seo\SeoMetaResolver;
use App\Services\Store\BreadcrumbMenus;
use App\Services\Store\ContentVersions;
use App\ValueObjects\SeoTarget;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * A blog post: published and ready in this language, with its author and dates shown and in the structured data (E-E-A-T).
 */
final readonly class PostController implements ContentTypePage
{
    /** The posts the blog item of the breadcrumb lists. */
    private const int MENU_POSTS = 30;

    private const int RELATED_POSTS = 3;

    public function __construct(private ContentUrl $urls, private JsonLdBuilder $jsonLd, private MarkdownMirror $mirror, private ContentAlternates $alternates, private SeoMetaResolver $seo, private ContentVersions $versions, private ContentBlockData $blockData, private RelatedLinks $related, private StorePages $pages) {}

    public function show(Slug $slug, string $locale, Request $request): View
    {
        $post = Post::findOrFail($slug->post_id);

        abort_if($post->status === PublicationStatus::Archived, 410);
        $this->versions->refuse($post, $locale);
        $translation = $post->translation($locale);
        abort_unless($post->status === PublicationStatus::Published && $translation instanceof PostTranslation && $translation->is_ready, 404);

        return view('store.post', $this->viewData($post, $translation, $slug->slug, $locale));
    }

    /**
     * What the post view draws, for the published post and for the panel preview of a draft.
     *
     * @return array<string, mixed>
     */
    public function viewData(Post $post, PostTranslation $translation, string $slug, string $locale): array
    {
        $url = $this->urls->absolute($slug, $locale);
        $trail = $this->jsonLd->trail($locale, $translation->title, $url, [['name' => __('store.blog.title', [], $locale), 'url' => $this->pages->path('blog', $locale)]]);
        $blocks = (array) ($translation->content_blocks['blocks'] ?? []);
        $team = app(PublishedPosts::class)->byline($locale);
        $seo = $this->seo->resolve(SeoTarget::of($post), $locale, 'blog-post', $translation->title, [$translation->excerpt, PageBlocks::bodyText($blocks)]);
        $published = $post->published_at?->toIso8601String();
        $modified = ($post->content_updated_at ?? $post->published_at)?->toIso8601String();

        return [
            'relatedSourceId' => $post->id,
            'cover' => app(PostCovers::class)->of([$post->id], $locale)[$post->id] ?? null,
            'alternates' => $this->alternates->for($post, $locale),
            'title' => $translation->title,
            'excerpt' => $translation->excerpt,
            'blocks' => $this->blockData->fill($blocks, $locale),
            'tocHeadings' => HeadingAnchors::of($blocks),
            'faq' => $seo->faq,
            'author' => $team,
            'authorUrl' => null,
            'authorBio' => app(BlogPageTexts::class)->for($locale)['trust_text'],
            'categories' => $this->related->categories($locale),
            ...$this->blogSidebar($post, $locale),
            'relatedPosts' => app(PublishedPosts::class)->related($post->id, $locale, self::RELATED_POSTS),
            'published' => $post->published_at,
            'updated' => $post->content_updated_at,
            'minutes' => $translation->reading_minutes,
            'canonical' => $url,
            'seo' => $seo,
            'article' => ['published' => $published, 'modified' => $modified],
            'markdownUrl' => $this->mirror->offers($post, $locale) ? $this->mirror->url($slug, $locale) : null,
            'breadcrumbs' => app(BreadcrumbMenus::class)->attach($this->jsonLd->crumbs($trail), 1, app(PublishedPosts::class)->latest($locale, self::MENU_POSTS), (string) parse_url($url, PHP_URL_PATH)),
            'jsonLd' => $this->jsonLd->post($translation->title, $translation->excerpt, $url, $locale, $trail, null, $published, $modified, $seo->ogImage?->url, null, [...PageBlocks::faqItems(['blocks' => $blocks]), ...$seo->faq], array_column(array_filter(HeadingAnchors::of($blocks), static fn (array $heading): bool => $heading['level'] === 2), 'label'), app(HowToSteps::class)->of($post, $translation->title, $blocks)),
        ];
    }

    /**
     * What the side column of the post draws: the search of the blog and its categories, the primary one of this post marked.
     *
     * @return array{blogCategories: list<array{name: string, title: string, summary: string|null, url: string, path: string, count: int}>, currentCategory: string|null, searchAction: string, searchName: string}
     */
    private function blogSidebar(Post $post, string $locale): array
    {
        $categories = app(BlogCategoryPages::class);
        $primary = $categories->ofPost($post->id, $locale)[0] ?? null;

        return [
            'blogCategories' => $categories->cards($locale),
            'currentCategory' => $primary === null ? null : (string) parse_url($primary['url'], PHP_URL_PATH),
            'searchAction' => $this->pages->url('blog'),
            'searchName' => (string) __('blog.search_parameter', [], $locale),
        ];
    }
}
