<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Services\Legal\LegalPages;
use App\Services\Routing\ContentUrl;
use App\Services\Seo\JsonLdBuilder;
use App\Services\Seo\MarkdownMirror;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Lang;

/**
 * One public legal page (YSL-01, YSL-13), or a group page (`Sözleşmelerimiz`, `Politikalarımız`; ADR-0782) that lists the published documents of its group.
 * Only a published version of the visitor's language is shown; anything else is a plain 404.
 */
final readonly class LegalPageController
{
    public function __construct(private LegalPages $pages, private ContentUrl $urls, private MarkdownMirror $mirror, private JsonLdBuilder $jsonLd) {}

    public function __invoke(string $code): View
    {
        $locale = app()->getLocale();
        $page = $this->pages->find($code, $locale);
        abort_if($page === null, 404);

        $slug = (string) config('legal.pages.'.$code.'.'.$locale);

        $title = (string) __('store.legal.documents.'.$code);
        $canonical = $this->urls->absolute($slug, $locale);
        $group = $this->pages->groupOpenedBy($code);
        $cards = $group === null ? [] : $this->pages->members($group, $locale);
        $description = $group === null ? (Lang::has('store.legal.descriptions.'.$code) ? (string) __('store.legal.descriptions.'.$code) : null) : trim(strip_tags((string) preg_replace('/^[^\n<]+\n\n/u', '', $page['body'])));
        $trail = $this->jsonLd->trail($locale, $title, $canonical);

        return view($group === null ? 'store.legal-page' : 'store.legal-group', [
            'cards' => $cards,
            'description' => $description,
            'code' => $code,
            'page' => $page,
            'title' => $title,
            'canonical' => $canonical,
            'jsonLd' => $group === null
                ? $this->jsonLd->page($title, $description, $canonical, $locale, $trail)
                : $this->jsonLd->infoPage($title, $description, $canonical, $locale, $trail, array_map(static fn (array $card): array => ['name' => $card['label'], 'url' => $card['url']], $cards)),
            'alternates' => $this->pages->alternates($code, $locale),
            'markdownUrl' => $this->mirror->has($slug, $locale) ? $this->mirror->url($slug, $locale) : null,
        ]);
    }
}
