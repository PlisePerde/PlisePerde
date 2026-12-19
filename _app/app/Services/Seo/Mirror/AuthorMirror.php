<?php

declare(strict_types=1);

namespace App\Services\Seo\Mirror;

use App\Models\User;
use App\Services\Content\AuthorPages;
use App\Services\Content\AuthorProfiles;
use App\Services\Content\PublishedPosts;
use App\Services\Content\RichText;
use App\Settings\GeneralSettings;

/**
 * The mirror of a blog author's page (ICR-17, AI-01): the biography in the page language and the author's published posts, each
 * linking its own mirror. Only someone with a published post in the language has a page, so no other account is ever described.
 */
final readonly class AuthorMirror
{
    private const int POSTS = 50;

    public function __construct(private MirrorRenderer $renderer, private AuthorProfiles $profiles, private PublishedPosts $posts, private GeneralSettings $general, private AuthorPages $authors) {}

    public function render(User $author, string $locale, string $canonical): string
    {
        return $this->renderer->inLocale($locale, function () use ($author, $locale, $canonical): string {
            $stored = $this->profiles->bio($author->id, $locale);
            $bio = $stored === null ? null : trim((string) preg_replace('/\s+/u', ' ', RichText::plain($stored)));
            $posts = $this->posts->byAuthor($author->id, $locale, self::POSTS);
            $lines = [];

            foreach ($posts as $post) {
                $date = $post['date']?->toDateString();
                $excerpt = $post['excerpt'] === null ? '' : ': '.trim((string) preg_replace('/\s+/u', ' ', $post['excerpt']));
                $lines[] = '- ['.$post['title'].']('.rtrim(rtrim($this->general->site_url, '/').'/'.ltrim($post['url'], '/'), '/').'.md)'.($date === null ? '' : ' ('.$date.')').$excerpt;
            }

            return $this->renderer->render('article', $locale, [
                'title' => $this->authors->nameOf($author, $locale),
                'summary' => $bio === '' ? null : $bio,
                'canonical' => $canonical,
                'facts' => [(string) __('mirror_content.posts') => (string) count($posts)],
                'body' => $lines === [] ? '' : '## '.__('mirror_content.posts')."\n\n".implode("\n", $lines),
                'faq' => [],
                'related' => [],
            ]);
        });
    }
}
