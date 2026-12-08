<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\PublicationStatus;
use App\Models\Page;
use App\Models\PageTranslation;
use App\Services\Cache\RequestMemo;
use App\Services\Routing\ContentUrl;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/**
 * The "how do I measure?" guide (SHB-08, glossary "ölçüm rehberi"): the published page marked with the guide's template key, in
 * the visitor's language only. Editors own every word and its address; without such a page there is no panel and no link.
 */
final readonly class MeasuringGuide
{
    public const string TEMPLATE_KEY = Page::TEMPLATE_MEASURING_GUIDE;

    public function __construct(private ContentUrl $urls, private RequestMemo $memo) {}

    public function url(string $locale): ?string
    {
        return $this->in($locale)['url'] ?? null;
    }

    /**
     * What the wizard's guide panel shows, with the address of the full page.
     *
     * @return array{title: string, blocks: list<array<string, mixed>>, url: string}|null
     */
    public function in(string $locale): ?array
    {
        return $this->memo->remember('measuring-guide:'.$locale, fn (): ?array => $this->read($locale));
    }

    /**
     * @return array{title: string, blocks: list<array<string, mixed>>, url: string}|null
     */
    private function read(string $locale): ?array
    {
        $row = DB::table('pages as p')
            ->join('page_translations as t', static fn (JoinClause $join) => $join->on('t.page_id', '=', 'p.id')->where('t.locale', $locale)->where('t.is_ready', true))
            ->join('slugs as s', static fn (JoinClause $join) => $join->on('s.page_id', '=', 'p.id')->where('s.locale', $locale))
            ->where('p.template_key', self::TEMPLATE_KEY)->where('p.status', PublicationStatus::Published->value)
            ->orderBy('p.id')->first(['t.id as translation_id', 's.slug']);

        if ($row === null) {
            return null;
        }

        $translation = PageTranslation::query()->findOrFail((int) $row->translation_id);

        return [
            'title' => (string) $translation->title,
            'blocks' => array_values((array) ($translation->content_blocks['blocks'] ?? [])),
            'url' => $this->urls->path((string) $row->slug, $locale),
        ];
    }
}
