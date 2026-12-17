<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Services\Legal\LegalGroupMembers;
use App\Services\Legal\LegalPages;
use App\Services\Routing\ContentUrl;
use App\Services\Seo\JsonLdBuilder;
use App\Services\Seo\MarkdownMirror;
use App\Services\Seo\SeoMetaResolver;
use App\Services\Store\BreadcrumbMenus;
use App\ValueObjects\SeoTarget;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Lang;

/**
 * One public legal page (YSL-01, YSL-13), or a group page (`Sözleşmelerimiz`, `Politikalarımız`; ADR-0782) that lists the published documents of its group.
 * Only a published version of the visitor's language is shown; anything else is a plain 404.
 */
final readonly class LegalPageController
{
    public function __construct(private LegalPages $pages, private ContentUrl $urls, private MarkdownMirror $mirror, private JsonLdBuilder $jsonLd, private SeoMetaResolver $seo, private LegalGroupMembers $groups) {}

    public function __invoke(string $code): View
    {
        $locale = app()->getLocale();
        $page = $this->pages->find($code, $locale);
        abort_if($page === null, 404);

        $slug = (string) config('legal.pages.'.$code.'.'.$locale);

        $title = (string) __('store.legal.documents.'.$code);
        $canonical = $this->urls->absolute($slug, $locale);
        $group = $this->pages->groupOpenedBy($code);
        $cards = $group === null ? [] : $this->groups->cards($group, $locale);
        $bodyText = trim(html_entity_decode(strip_tags((string) preg_replace('/^[^\n<]+\n\n/u', '', $page['body'])), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $fallback = $group === null && Lang::has('store.legal.descriptions.'.$code) ? (string) __('store.legal.descriptions.'.$code) : $bodyText;
        $seo = $this->seo->resolve(SeoTarget::legal($code), $locale, 'legal', $title, $fallback);
        $description = $seo->description;
        $parent = $this->pages->parentOf($code);
        $parentSlug = $parent === null ? '' : (string) config('legal.pages.'.$parent.'.'.$locale);
        $parentGroup = $parent === null ? null : $this->pages->groupOpenedBy($parent);
        $hub = $parentSlug === '' ? null : ['name' => (string) __('store.legal.documents.'.$parent), 'url' => $this->urls->absolute($parentSlug, $locale)];
        $trail = $this->jsonLd->trail($locale, $title, $canonical, $hub === null ? [] : [$hub]);
        $modified = $page['effective_at'] === null ? null : Carbon::parse($page['effective_at'], 'UTC')->toIso8601String();

        return view($group === null ? 'store.legal-page' : 'store.legal-group', [
            'cards' => $cards,
            'description' => $description,
            'seo' => $seo,
            'breadcrumbs' => app(BreadcrumbMenus::class)->attach($this->jsonLd->crumbs($trail), 1, $hub === null || $parentGroup === null ? [] : $this->groups->cards($parentGroup, $locale), (string) parse_url($canonical, PHP_URL_PATH)),
            'code' => $code,
            'page' => $page,
            'title' => $title,
            'canonical' => $canonical,
            'jsonLd' => $group === null
                ? $this->jsonLd->page($title, $description, $canonical, $locale, $trail, hub: $hub, modified: $modified)
                : $this->jsonLd->infoPage($title, $description, $canonical, $locale, $trail, array_map(static fn (array $card): array => ['name' => $card['label'], 'url' => $card['url']], $cards)),
            'alternates' => $this->pages->alternates($code, $locale),
            'markdownUrl' => $this->mirror->has($slug, $locale) ? $this->mirror->url($slug, $locale) : null,
        ]);
    }
}
