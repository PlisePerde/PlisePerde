<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Store\PageController;
use App\Http\Controllers\Store\PostController;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Models\Post;
use App\Models\PostTranslation;
use App\Models\User;
use App\Services\Content\HomeDrafts;
use App\Services\Identity\AuthGuards;
use App\Services\Localization\Locales;
use App\Services\Routing\SlugRegistry;
use App\Services\Store\HomeContent;
use App\Services\Store\HomePageData;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * `/{admin}/content-preview/{type}/{publicId}/{locale}/?signature=…`: a saved page or post as it would look, ready or not,
 * or the home page draft (the published blocks while there is no draft).
 * Without a staff session, the right to see the record and a signature that has not run out, there is nothing here (404);
 * the answer is never indexed or cached (BU-02).
 */
final readonly class ContentPreviewController
{
    public function __construct(private PageController $pages, private PostController $posts, private Locales $locales, private SlugRegistry $slugs, private HomeDrafts $drafts, private HomeContent $homeContent, private HomePageData $homePage) {}

    public function __invoke(Request $request, string $type, string $publicId, string $locale): Response
    {
        abort_unless($request->hasValidSignature() && in_array($locale, $this->locales->codes(), true), 404);
        $record = $type === 'post' ? Post::findByPublicId($publicId) : Page::findByPublicId($publicId);
        $viewer = $request->user(AuthGuards::STAFF);
        abort_unless($record !== null && $viewer instanceof User && $viewer->can('view', $record), 404);
        // The home page has no text of its own to preview as a page, and a page is never previewed as the home page.
        abort_unless($type !== 'page' || ($record instanceof Page && $record->kind !== Page::KIND_HOME), 404);

        app()->setLocale($locale);

        if ($type === 'home') {
            abort_unless($record instanceof Page && $record->kind === Page::KIND_HOME && $viewer->can('Update:Page'), 404);

            return $this->answer('store.home', $this->homeData($record, $locale));
        }

        $translation = $record->translation($locale);
        $slug = $this->slugs->slugOf($record, $locale) ?? $publicId;

        $data = match (true) {
            $record instanceof Page && $translation instanceof PageTranslation => $this->pages->viewData($record, $translation, $slug, $locale),
            $record instanceof Post && $translation instanceof PostTranslation => $this->posts->viewData($record, $translation, $slug, $locale),
            default => abort(404),
        };

        return $this->answer($record instanceof Page ? 'store.page' : 'store.post', $data);
    }

    /**
     * @return array<string, mixed>
     */
    private function homeData(Page $home, string $locale): array
    {
        $stored = $this->drafts->find()['translations'][$locale] ?? null;
        $translation = $home->translation($locale);
        $blocks = (array) ($stored['blocks'] ?? ($translation instanceof PageTranslation ? ($translation->content_blocks['blocks'] ?? []) : []));

        // A language without blocks shows the default layout, as the published page does.
        return $this->homePage->for($locale, $blocks === [] ? null : $this->homeContent->resolveAll($blocks, $locale));
    }

    /**
     * A preview is never the canonical address of anything and carries no search or sharing data.
     *
     * @param  view-string  $view
     * @param  array<string, mixed>  $data
     */
    private function answer(string $view, array $data): Response
    {
        $data = ['robots' => 'noindex, nofollow', 'seo' => null, 'canonical' => null, 'jsonLd' => null, 'markdownUrl' => null, 'alternates' => []] + $data;

        return response()->view($view, $data)->header('Cache-Control', 'private, no-store')->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
