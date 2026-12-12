<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Contracts\ContentTypePage;
use App\Enums\PublicationStatus;
use App\Models\Post;
use App\Models\PostTranslation;
use App\Models\Slug;
use App\Services\Content\AuthorPages;
use App\Services\Content\AuthorProfiles;
use App\Services\Content\ContentBlockData;
use App\Services\Content\HeadingAnchors;
use App\Services\Content\PageBlocks;
use App\Services\Content\PostCovers;
use App\Services\Content\PublishedPosts;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\StorePages;
use App\Services\Seo\ContentAlternates;
use App\Services\Seo\JsonLdBuilder;
use App\Services\Seo\MarkdownMirror;
use App\Services\Seo\RelatedLinks;
use App\Services\Seo\SeoMetaResolver;
use App\Services\Store\ContentVersions;
use App\ValueObjects\SeoTarget;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * A blog post: published and ready in this language, with its author and dates shown and in the structured data (E-E-A-T).
 */
final readonly class PostController implements ContentTypePage
{
    private const int RELATED_POSTS = 3;

    public function __construct(private ContentUrl $urls, private JsonLdBuilder $jsonLd, private MarkdownMirror $mirror, private ContentAlternates $alternates, private SeoMetaResolver $seo, private ContentVersions $versions, private ContentBlockData $blockData, private AuthorPages $authors, private RelatedLinks $related, private StorePages $pages) {}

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
        $author = $post->author;
        $authorUrl = $this->authors->linkFor($author, $locale);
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
            'author' => $author?->name,
            'authorUrl' => $authorUrl,
            'authorBio' => $author === null ? null : app(AuthorProfiles::class)->bio($author->id, $locale),
            'categories' => $this->related->categories($locale),
            'relatedPosts' => app(PublishedPosts::class)->related($post->id, $translation->category_label, $locale, self::RELATED_POSTS),
            'published' => $post->published_at,
            'updated' => $post->content_updated_at,
            'minutes' => $translation->reading_minutes,
            'canonical' => $url,
            'seo' => $seo,
            'article' => ['published' => $published, 'modified' => $modified],
            'markdownUrl' => $this->mirror->offers($post, $locale) ? $this->mirror->url($slug, $locale) : null,
            'breadcrumbs' => $this->jsonLd->crumbs($trail),
            'jsonLd' => $this->jsonLd->post($translation->title, $translation->excerpt, $url, $locale, $trail, $author?->name, $published, $modified, $seo->ogImage?->url, $authorUrl, [...PageBlocks::faqItems(['blocks' => $blocks]), ...$seo->faq]),
        ];
    }
}
