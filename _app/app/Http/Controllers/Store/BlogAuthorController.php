<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Models\User;
use App\Services\Content\AuthorPages;
use App\Services\Content\AuthorProfiles;
use App\Services\Content\PublishedPosts;
use App\Services\Content\RichText;
use App\Services\Routing\StorePages;
use App\Services\Seo\JsonLdBuilder;
use App\Services\Seo\MarkdownMirror;
use App\Services\Seo\SeoMetaResolver;
use App\ValueObjects\SeoTarget;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * The page of one blog author (ICR-17): name, short biography in the page language and the author's published posts. Only
 * someone with a published post in this language has a page, so no other account can be looked up through it. An author with an
 * address word in the language answers the old public id address with one 301 to it (ADR-0830).
 */
final readonly class BlogAuthorController
{
    private const int POSTS = 50;

    public function __construct(private PublishedPosts $posts, private AuthorProfiles $profiles, private StorePages $pages, private SeoMetaResolver $seo, private JsonLdBuilder $jsonLd, private AuthorPages $authors, private MarkdownMirror $mirror) {}

    public function __invoke(string $publicId): View|RedirectResponse
    {
        $locale = app()->getLocale();
        $author = $this->authors->find($publicId, $locale);
        $posts = $author instanceof User ? $this->posts->byAuthor($author->id, $locale, self::POSTS) : [];
        abort_if(! $author instanceof User || $posts === [], 404);

        if ($publicId !== $this->authors->keyOf($author, $locale)) {
            return redirect()->to($this->authors->path($author, $locale), 301);
        }

        $name = $this->authors->nameOf($author, $locale);
        $stored = $this->profiles->bio($author->id, $locale);
        $bio = $stored === null ? null : RichText::plain($stored);
        $description = $bio === null || $bio === '' ? (string) __('seo.author.intro', ['name' => $name]) : (string) preg_replace('/\s+/u', ' ', $bio);
        $url = $this->authors->url($author, $locale);
        $trail = $this->jsonLd->trail($locale, $name, $url, [['name' => (string) __('store.blog.title'), 'url' => $this->pages->path('blog', $locale)]]);

        return view('store.blog-author', [
            'name' => $name,
            'bio' => $stored !== null && RichText::isMarkup($stored) ? null : $bio,
            'bioHtml' => $stored !== null && RichText::isMarkup($stored) ? RichText::render($stored) : null,
            'items' => $posts,
            'description' => $description,
            'canonical' => $url,
            'markdownUrl' => $this->mirror->hasAuthor($author, $locale) ? $this->mirror->authorUrl($author, $locale) : null,
            'alternates' => $this->authors->alternates($author),
            'breadcrumbs' => $this->jsonLd->crumbs($trail),
            'jsonLd' => $this->jsonLd->page($name, $description, $url, $locale, $trail),
            // The author has a title and a description of their own; only the blog's indexing choice is shared with the blog page (spec 111).
            'seo' => $this->seo->resolve(null, $locale, 'blog', (string) __('seo.author.title', ['name' => $name]), $description, $this->seo->allowsIndexing(SeoTarget::route(SeoTarget::ROUTE_BLOG_INDEX), $locale) ? 'index, follow' : 'noindex, follow'),
        ]);
    }
}
