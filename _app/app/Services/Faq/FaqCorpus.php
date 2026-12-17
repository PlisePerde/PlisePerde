<?php

declare(strict_types=1);

namespace App\Services\Faq;

use App\Enums\PublicationStatus;
use App\Services\Cache\FailSoftCache;
use App\Services\Content\FaqItems;
use App\Services\Content\PageBlocks;
use App\Services\Content\RichText;
use App\Services\Localization\TurkishText;
use App\Services\Routing\ContentUrl;
use App\Services\Search\SearchCorpus;
use App\Settings\GeneralSettings;
use Illuminate\Support\Facades\DB;

/**
 * Every question and answer the site shows in one language (spec 097): the FAQ page, and the FAQ list of every published page,
 * blog post, category, product and of the home page (`seo.{locale}.faq`, AGENTS rule 17). Each entry names the page it stands
 * on, so a visitor who finds it can open it there. Cached per language until the content or an FAQ list changes.
 *
 * @phpstan-type Entry array{question: string, answer: string, page: string, url: string, fields: array{title: string, keywords: string, summary: string, body: string}}
 */
final readonly class FaqCorpus
{
    /** The tables that hold a target's name and address, by the `seo_metadata` column that points at it. */
    private const array TARGETS = [
        'page_id' => ['table' => 'pages', 'translations' => 'page_translations', 'key' => 'page_id', 'name' => 'title'],
        'post_id' => ['table' => 'posts', 'translations' => 'post_translations', 'key' => 'post_id', 'name' => 'title'],
        'category_id' => ['table' => 'categories', 'translations' => 'category_translations', 'key' => 'category_id', 'name' => 'name'],
        'product_id' => ['table' => 'products', 'translations' => 'product_translations', 'key' => 'product_id', 'name' => 'name'],
    ];

    public function __construct(
        private SearchCorpus $search,
        private FaqItems $items,
        private ContentUrl $urls,
        private TurkishText $text,
        private GeneralSettings $general,
        private FailSoftCache $cache,
    ) {}

    /**
     * @return list<Entry>
     */
    public function in(string $locale): array
    {
        /** @var list<Entry> $entries */
        $entries = $this->cache->remember('faq-corpus:'.$locale.':'.$this->version(), config()->integer('search.corpus_cache_seconds'), fn (): array => $this->build($locale));

        return $entries;
    }

    /**
     * Changes whenever the search corpus or an FAQ list does.
     */
    public function version(): string
    {
        $seo = DB::selectOne('select count(*) as n, max(updated_at) as m from seo_metadata where faq is not null');

        return $this->search->version().':'.hash('xxh128', (string) json_encode($seo));
    }

    /**
     * @return list<Entry>
     */
    private function build(string $locale): array
    {
        $entries = [];

        foreach ([...$this->faqPage($locale), ...$this->home($locale), ...$this->targets($locale)] as $entry) {
            // The same question on two pages is offered once: where it was found first (the FAQ page, then the home page).
            $entries[$this->text->fold($entry['question'], $locale)] ??= $entry + ['fields' => [
                'title' => $this->text->fold($entry['question'], $locale),
                'keywords' => '',
                'summary' => $this->text->fold($entry['page'], $locale),
                'body' => $this->text->fold(RichText::plain($entry['answer']), $locale),
            ]];
        }

        return array_values($entries);
    }

    /**
     * @return list<array{question: string, answer: string, page: string, url: string}>
     */
    private function faqPage(string $locale): array
    {
        $page = DB::table('page_translations as t')->join('pages as p', 'p.id', '=', 't.page_id')
            ->where('p.status', PublicationStatus::Published->value)->whereNotNull('p.published_at')->where('p.kind', FaqItems::PAGE_KIND)
            ->where('t.locale', $locale)->where('t.is_ready', true)->orderBy('p.id')->first(['p.id', 't.title', 't.content_blocks']);
        $slug = $page === null ? null : DB::table('slugs')->where('locale', $locale)->where('page_id', $page->id)->value('slug');

        if ($page === null || ! is_string($slug)) {
            return [];
        }

        $blocks = json_decode((string) $page->content_blocks, true);

        return array_map(fn (array $item): array => ['question' => $item['question'], 'answer' => $item['answer'], 'page' => (string) $page->title, 'url' => $this->urls->path($slug, $locale)],
            [...$this->items->in($locale), ...PageBlocks::faqItems(is_array($blocks) ? $blocks : [])]);
    }

    /**
     * @return list<array{question: string, answer: string, page: string, url: string}>
     */
    private function home(string $locale): array
    {
        $faq = DB::table('seo_metadata')->where('route_key', 'home')->where('locale', $locale)->value('faq');

        return $this->pairs($faq, $this->general->brand_name, $this->urls->path('', $locale));
    }

    /**
     * @return list<array{question: string, answer: string, page: string, url: string}>
     */
    private function targets(string $locale): array
    {
        $entries = [];

        foreach (self::TARGETS as $column => $target) {
            $rows = DB::table('seo_metadata as m')
                ->join($target['table'].' as o', 'o.id', '=', 'm.'.$column)
                ->join($target['translations'].' as t', static fn ($join) => $join->on('t.'.$target['key'], '=', 'o.id')->where('t.locale', $locale))
                ->join('slugs as s', static fn ($join) => $join->on('s.'.$column, '=', 'o.id')->where('s.locale', $locale))
                ->where('m.locale', $locale)->whereNotNull('m.faq')->where('m.robots_index', true)
                ->where('o.status', PublicationStatus::Published->value)
                ->when($column !== 'category_id', static fn ($query) => $query->whereNotNull('o.published_at'))
                ->when($column === 'page_id', static fn ($query) => $query->where('o.kind', '<>', 'legal'))
                ->orderBy('m.id')
                ->get(['m.faq', 't.'.$target['name'].' as name', 's.slug']);

            foreach ($rows as $row) {
                array_push($entries, ...$this->pairs($row->faq, (string) $row->name, $this->urls->path((string) $row->slug, $locale)));
            }
        }

        return $entries;
    }

    /**
     * @return list<array{question: string, answer: string, page: string, url: string}>
     */
    private function pairs(mixed $faq, string $page, string $url): array
    {
        $items = is_string($faq) ? json_decode($faq, true) : null;
        $pairs = [];

        foreach (is_array($items) ? $items : [] as $item) {
            if (is_array($item) && is_string($item['question'] ?? null) && is_string($item['answer'] ?? null) && trim($item['question']) !== '' && trim($item['answer']) !== '') {
                $pairs[] = ['question' => trim($item['question']), 'answer' => $item['answer'], 'page' => $page, 'url' => $url];
            }
        }

        return $pairs;
    }
}
