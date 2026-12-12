<?php

declare(strict_types=1);

namespace App\Services\Legal;

use App\Services\Cache\RequestMemo;
use App\Services\Localization\Locales;
use App\Services\Routing\ContentUrl;
use App\Settings\SeoSettings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The public legal pages (YSL-01…13). A page is shown only from the published version of its language; the seller and site
 * placeholders are filled from the settings so no business data is typed into the text (YSL-04). Order and buyer
 * placeholders belong to the filled contract at checkout and stay visible as placeholders on the public template.
 */
final readonly class LegalPages
{
    private const string IMPRINT = 'imprint';

    public function __construct(private ContentUrl $urls, private SellerPlaceholders $seller, private Locales $locales, private SeoSettings $seo, private RequestMemo $memo) {}

    /**
     * @return array{code: string, version_no: int, effective_at: string|null, body: string, previous: list<array{version_no: int, effective_at: string|null}>}|null
     */
    public function find(string $code, string $locale): ?array
    {
        $document = DB::table('legal_documents')->where('code_key', $code)->first();

        if ($document === null) {
            return null;
        }

        $published = DB::table('legal_document_versions')->where('legal_document_id', $document->id)->where('locale', $locale)->where('status', 'published')->first();

        if ($published === null) {
            return null;
        }

        /** @var list<array{version_no: int, effective_at: string|null}> $previous */
        $previous = DB::table('legal_document_versions')->where('legal_document_id', $document->id)->where('locale', $locale)->where('status', 'retired')->orderByDesc('version_no')
            ->get(['version_no', 'effective_at'])->map(static fn (object $row): array => ['version_no' => (int) $row->version_no, 'effective_at' => $row->effective_at === null ? null : (string) $row->effective_at])->values()->all();

        return [
            'code' => $code,
            'version_no' => (int) $published->version_no,
            'effective_at' => $published->effective_at === null ? null : (string) $published->effective_at,
            'body' => $this->fill($code, (string) $published->body, $locale),
            'previous' => $previous,
        ];
    }

    /**
     * The link of one document in this language, or null while it has no published version or no URL there (YSL-15).
     *
     * @return array{label: string, url: string}|null
     */
    public function link(string $code, string $locale): ?array
    {
        /** @var string|null $slug */
        $slug = config('legal.pages.'.$code.'.'.$locale);

        if ($slug === null || ! in_array($code, $this->publishedCodes($locale), true)) {
            return null;
        }

        return ['label' => (string) __('store.legal.documents.'.$code, [], $locale), 'url' => $this->urls->path($slug, $locale)];
    }

    /**
     * Footer links: the footer documents (`legal.footer`) that have a published version in this language and a URL there (YSL-03).
     *
     * @return list<array{label: string, url: string}>
     */
    public function links(string $locale): array
    {
        $links = [];

        /** @var array<string, array<string, string>> $pages */
        $pages = config('legal.pages');
        $published = $this->publishedCodes($locale);

        foreach (config()->array('legal.footer') as $code) {
            $slugs = $pages[$code] ?? [];

            if (! isset($slugs[$locale]) || ! in_array($code, $published, true)) {
                continue;
            }

            $links[] = ['label' => (string) __('store.legal.documents.'.$code, [], $locale), 'url' => $this->urls->path($slugs[$locale], $locale)];
        }

        return $links;
    }

    /**
     * The hreflang set of one document (SEO-24…SEO-28): every active, indexable language that has both a URL and a
     * published version, plus `x-default`. Empty when the document is not public in the current language.
     *
     * @return array<string, string> hreflang => absolute URL
     */
    public function alternates(string $code, string $current): array
    {
        $published = $this->publishedLocales($code);

        if (! isset($published[$current]) || $this->slug($code, $current) === null) {
            return [];
        }

        $alternates = [];
        $byCode = [];

        foreach ($this->locales->active() as $locale) {
            $slug = $this->slug($code, $locale->code);

            if ($slug !== null && isset($published[$locale->code]) && in_array($locale->code, $this->seo->indexable_locales, true)) {
                $byCode[$locale->code] = $alternates[$locale->language_tag] = $this->urls->absolute($slug, $locale->code);
            }
        }

        // No x-default unless the x-default language version is itself listed (SEO-25).
        if (isset($byCode[$this->seo->x_default_locale])) {
            $alternates['x-default'] = $byCode[$this->seo->x_default_locale];
        }

        return $alternates;
    }

    /**
     * Sitemap rows of the legal pages of one group (`contracts` or `policies`, ADR-0782) in one language (YSL-03): the group page and its
     * published documents with their real publication date.
     *
     * @return list<array{loc: string, label: string, lastmod: string|null, alternates: array<string, string>}>
     */
    public function sitemapEntries(string $locale, string $group): array
    {
        $entries = [];

        foreach ([$this->indexOf($group), ...$this->documentsOf($group)] as $code) {
            $publishedAt = $this->publishedLocales($code)[$locale] ?? null;
            $slug = $this->slug($code, $locale);

            if ($publishedAt === null || $slug === null) {
                continue;
            }

            $entries[] = ['loc' => $this->urls->absolute($slug, $locale), 'label' => (string) __('store.legal.documents.'.$code, [], $locale), 'lastmod' => $publishedAt === '' ? null : Carbon::parse($publishedAt, 'UTC')->toIso8601String(), 'alternates' => $this->alternates($code, $locale)];
        }

        return $entries;
    }

    /**
     * The group (`contracts`, `policies`) a document belongs to, as a member or as the group page; null for a document outside every group.
     */
    public function groupOf(string $code): ?string
    {
        foreach (array_keys(config()->array('legal.groups')) as $group) {
            if ($code === $this->indexOf((string) $group) || in_array($code, $this->documentsOf((string) $group), true)) {
                return (string) $group;
            }
        }

        return null;
    }

    /**
     * The group a group page opens (its document code is the group's `index`), or null when the code is no group page.
     */
    public function groupOpenedBy(string $code): ?string
    {
        foreach (array_keys(config()->array('legal.groups')) as $group) {
            if ($code === $this->indexOf((string) $group)) {
                return (string) $group;
            }
        }

        return null;
    }

    /**
     * The links of the documents of a group that are published in this language, in the group's order, with their short description.
     *
     * @return list<array{label: string, description: string, url: string}>
     */
    public function members(string $group, string $locale): array
    {
        $cards = [];

        foreach ($this->documentsOf($group) as $code) {
            $link = $this->link($code, $locale);

            if ($link !== null) {
                $cards[] = [...$link, 'description' => (string) __('store.legal.descriptions.'.$code, [], $locale)];
            }
        }

        return $cards;
    }

    /**
     * The group page a document is listed on (its document code), or null for a group page and for a document outside every group.
     */
    public function parentOf(string $code): ?string
    {
        $group = $this->groupOf($code);

        return $group === null || $code === $this->indexOf($group) ? null : $this->indexOf($group);
    }

    private function indexOf(string $group): string
    {
        return config()->string('legal.groups.'.$group.'.index');
    }

    /**
     * @return list<string>
     */
    private function documentsOf(string $group): array
    {
        return array_values(array_map(strval(...), config()->array('legal.groups.'.$group.'.documents')));
    }

    public function slug(string $code, string $locale): ?string
    {
        /** @var array<string, array<string, string>> $pages */
        $pages = config('legal.pages');

        return $pages[$code][$locale] ?? null;
    }

    /**
     * @return array<string, string> language code => publication time of its published version ('' when unknown)
     */
    public function publishedLocales(string $code): array
    {
        /** @var array<string, string> $locales */
        $locales = DB::table('legal_document_versions')
            ->join('legal_documents', 'legal_documents.id', '=', 'legal_document_versions.legal_document_id')
            ->where('legal_documents.code_key', $code)->where('legal_document_versions.status', 'published')
            ->get(['legal_document_versions.locale', 'legal_document_versions.published_at'])
            ->mapWithKeys(static fn (object $row): array => [(string) $row->locale => (string) ($row->published_at ?? '')])->all();

        return $locales;
    }

    /**
     * The documents that have a published version in this language, read once per request: the footer of every page asks for
     * all of them.
     *
     * @return list<string>
     */
    private function publishedCodes(string $locale): array
    {
        return $this->memo->remember('legal:published:'.$locale, static fn (): array => array_values(array_map(strval(...), DB::table('legal_document_versions as v')
            ->join('legal_documents as d', 'd.id', '=', 'v.legal_document_id')
            ->where('v.locale', $locale)->where('v.status', 'published')
            ->distinct()->pluck('d.code_key')->all())));
    }

    private function fill(string $code, string $body, string $locale): string
    {
        $values = $this->seller->values() + LegalPlaceholders::orderNotes($locale);

        // The imprint lists the seller's details one per line; a detail the shop has not filled in is not shown at all.
        if ($code === self::IMPRINT) {
            $body = LegalPlaceholders::withoutEmptyDetailLines($body, $values);
        }

        return LegalPlaceholders::substitute($body, $values);
    }
}
