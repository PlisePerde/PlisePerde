<?php

declare(strict_types=1);

namespace App\Services\Search;

use App\Enums\PublicationStatus;
use App\Services\Cache\FailSoftCache;
use App\Services\Cache\PublicContentStamp;
use App\Services\Content\FaqItems;
use App\Services\Content\PageBlocks;
use App\Services\Content\RichText;
use App\Services\Legal\LegalPages;
use App\Services\Localization\TurkishText;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\StorePages;
use App\Services\Seo\BlocksMarkdown;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;

/**
 * The folded texts the search reads beside the product names (ARA-03 fields, kept in the cache instead of a table, ADR-0752):
 * for every language the other texts of the published products and one document per category, page, blog post, question,
 * localized shop page and published legal text. No price, stock or personal data is kept (ARA-12). The key carries the public
 * content stamp and a fingerprint of the source tables, so a change is searched at once.
 *
 * @phpstan-type Fields array{title: string, keywords: string, summary: string, body: string}
 * @phpstan-type Document array{name: string, url: string, fields: Fields}
 * @phpstan-type Corpus array{products: array<int, array{name: string, fields: Fields}>, content: array<string, list<Document>>}
 */
#[Scoped]
final class SearchCorpus
{
    /** Result groups of the content documents, in the order every search surface shows them. */
    public const array GROUPS = ['categories', 'pages', 'posts', 'faq', 'legal'];

    /** What the panel can switch off: the groups above and the localized shop pages, listed among the pages. */
    public const array TYPES = ['categories', 'pages', 'store', 'posts', 'faq', 'legal'];

    private const array FINGERPRINT_TABLES = [
        'products' => 'updated_at', 'product_translations' => 'id', 'product_tags' => 'id', 'product_options' => 'id', 'option_translations' => 'id',
        'categories' => 'updated_at', 'category_translations' => 'id', 'pages' => 'updated_at', 'page_translations' => 'updated_at',
        'posts' => 'updated_at', 'post_translations' => 'updated_at', 'faqs' => 'updated_at', 'faq_translations' => 'updated_at',
        'legal_document_versions' => 'updated_at', 'slugs' => 'updated_at', 'text_overrides' => 'updated_at',
    ];

    /** @var array<string, Corpus> */
    private array $loaded = [];

    public function __construct(
        private readonly TurkishText $text,
        private readonly ContentUrl $urls,
        private readonly StorePages $storePages,
        private readonly LegalPages $legal,
        private readonly FaqItems $questions,
        private readonly PublicContentStamp $stamp,
        private readonly FailSoftCache $cache,
    ) {}

    /**
     * @return Corpus
     */
    public function in(string $locale): array
    {
        $key = 'search-corpus:'.$locale.':'.$this->version();

        /** @var Corpus $corpus */
        $corpus = $this->loaded[$key] ??= $this->cache->remember($key, config()->integer('search.corpus_cache_seconds'), fn (): array => [
            'products' => $this->products($locale),
            'content' => [
                'categories' => $this->categories($locale),
                'pages' => $this->pages($locale),
                'store' => $this->shopPages($locale),
                'posts' => $this->posts($locale),
                'faq' => $this->faq($locale),
                'legal' => $this->legalTexts($locale),
            ],
        ]);

        return $corpus;
    }

    /**
     * Changes whenever a source of the corpus does.
     */
    public function version(): string
    {
        $columns = [];

        foreach (self::FINGERPRINT_TABLES as $table => $column) {
            $columns[] = '(select count(*) from '.$table.') as '.$table.'_n';
            $columns[] = '(select max('.$column.') from '.$table.') as '.$table.'_m';
        }

        return $this->stamp->value().':'.hash('xxh128', (string) json_encode(DB::selectOne('select '.implode(', ', $columns))));
    }

    /**
     * @return Fields
     */
    private function fields(string $locale, string $title, string $keywords = '', string $summary = '', string $body = ''): array
    {
        $fold = fn (string $value): string => $this->text->fold($value, $locale);

        return ['title' => $fold($title), 'keywords' => $fold($keywords), 'summary' => $fold($summary), 'body' => $this->distinctWords($fold($body))];
    }

    private function distinctWords(string $folded): string
    {
        $words = array_unique(preg_split('/\s+/u', $folded, -1, PREG_SPLIT_NO_EMPTY) ?: []);

        return implode(' ', array_slice($words, 0, config()->integer('search.body_word_limit')));
    }

    /**
     * @param  array<int|string, mixed>|string|null  $blocks  the stored block document
     */
    private function blockText(array|string|null $blocks): string
    {
        $document = is_string($blocks) ? json_decode($blocks, true) : $blocks;

        return BlocksMarkdown::render(array_values((array) (is_array($document) ? ($document['blocks'] ?? []) : [])));
    }

    /**
     * Category names, option values, tags, stock-independent texts and the descriptions of the published products.
     *
     * @return array<int, array{name: string, fields: Fields}>
     */
    private function products(string $locale): array
    {
        $rows = DB::table('product_translations as t')->join('products as p', 'p.id', '=', 't.product_id')
            ->where('p.status', PublicationStatus::Published->value)->where('t.locale', $locale)->where('t.is_ready', true)
            ->get(['p.id', 'p.brand', 't.name', 't.name_folded', 't.short_description', 't.description', 't.content_blocks']);
        $ids = $rows->pluck('id')->all();
        $keywords = [];
        $sources = [
            DB::table('category_product as cp')->join('categories as c', 'c.id', '=', 'cp.category_id')
                ->join('category_translations as ct', static fn ($join) => $join->on('ct.category_id', '=', 'c.id')->where('ct.locale', $locale))
                ->where('c.status', PublicationStatus::Published->value)->whereIn('cp.product_id', $ids)->get(['cp.product_id', 'ct.name as word']),
            DB::table('product_options as po')->join('options as o', 'o.id', '=', 'po.option_id')
                ->join('option_translations as ot', static fn ($join) => $join->on('ot.option_id', '=', 'o.id')->where('ot.locale', $locale))
                ->where('po.is_active', true)->where('o.is_active', true)->whereIn('po.product_id', $ids)->get(['po.product_id', 'ot.name as word']),
            DB::table('product_tags')->whereIn('product_id', $ids)->get(['product_id', 'tag as word']),
        ];

        foreach ($sources as $source) {
            foreach ($source as $row) {
                $keywords[(int) $row->product_id][] = (string) $row->word;
            }
        }

        $products = [];

        foreach ($rows as $row) {
            $id = (int) $row->id;
            $words = [...($keywords[$id] ?? []), (string) $row->brand];
            $fields = $this->fields($locale, '', implode(' ', $words), RichText::plain($row->short_description), RichText::plain($row->description).' '.$this->blockText($row->content_blocks));
            // The name is the stored folded one, the same the name search reads (ARA-09).
            $products[$id] = ['name' => (string) $row->name, 'fields' => ['title' => (string) $row->name_folded] + $fields];
        }

        return $products;
    }

    /**
     * The address of every listed record in this language, read in one query.
     *
     * @param  literal-string  $column
     * @param  array<array-key, mixed>  $ids
     * @return array<int, string> record id => path
     */
    private function paths(string $column, array $ids, string $locale): array
    {
        $paths = [];

        foreach (DB::table('slugs')->where('locale', $locale)->whereIn($column, $ids)->get([$column.' as record', 'slug']) as $row) {
            $paths[(int) $row->record] = $this->urls->path((string) $row->slug, $locale);
        }

        return $paths;
    }

    /**
     * @return list<Document>
     */
    private function categories(string $locale): array
    {
        $rows = DB::table('category_translations as t')->join('categories as c', 'c.id', '=', 't.category_id')
            ->leftJoin('category_translations as parent', static fn ($join) => $join->on('parent.category_id', '=', 'c.parent_id')->where('parent.locale', $locale))
            ->where('c.status', PublicationStatus::Published->value)->where('t.locale', $locale)->where('t.is_ready', true)
            ->orderBy('t.id')->get(['c.id', 't.name', 't.description', 'parent.name as parent_name']);
        $paths = $this->paths('category_id', $rows->pluck('id')->all(), $locale);
        $documents = [];

        foreach ($rows as $row) {
            if (isset($paths[(int) $row->id])) {
                $documents[] = ['name' => (string) $row->name, 'url' => $paths[(int) $row->id], 'fields' => $this->fields($locale, (string) $row->name, (string) $row->parent_name, '', RichText::plain($row->description))];
            }
        }

        return $documents;
    }

    /**
     * Published pages; the home page is the site itself and a legal page is read from its published version below.
     *
     * @return list<Document>
     */
    private function pages(string $locale): array
    {
        $rows = DB::table('page_translations as t')->join('pages as p', 'p.id', '=', 't.page_id')
            ->where('p.status', PublicationStatus::Published->value)->whereNotNull('p.published_at')->whereNotIn('p.kind', ['home', 'legal'])
            ->where('t.locale', $locale)->where('t.is_ready', true)->orderBy('t.id')->get(['p.id', 't.title', 't.summary', 't.content_blocks']);

        return $this->articles($rows->all(), 'page_id', $locale);
    }

    /**
     * @return list<Document>
     */
    private function posts(string $locale): array
    {
        $rows = DB::table('post_translations as t')->join('posts as p', 'p.id', '=', 't.post_id')
            ->where('p.status', PublicationStatus::Published->value)->whereNotNull('p.published_at')
            ->where('t.locale', $locale)->where('t.is_ready', true)->orderBy('t.id')
            ->selectRaw('p.id, t.title, t.excerpt as summary, t.content_blocks, (select pt.title from blog_category_post bcp join blog_categories bc on bc.id = bcp.blog_category_id join page_translations pt on pt.page_id = bc.page_id and pt.locale = ? where bcp.post_id = p.id and bcp.is_primary = 1 limit 1) as category_label', [$locale])->get();

        return $this->articles($rows->all(), 'post_id', $locale);
    }

    /**
     * @param  array<array-key, \stdClass>  $rows  id, title, summary, content_blocks and for a post the title of its primary category as category_label
     * @param  literal-string  $column
     * @return list<Document>
     */
    private function articles(array $rows, string $column, string $locale): array
    {
        $paths = $this->paths($column, array_column($rows, 'id'), $locale);
        $documents = [];

        foreach ($rows as $row) {
            if (isset($paths[(int) $row->id])) {
                $documents[] = ['name' => (string) $row->title, 'url' => $paths[(int) $row->id], 'fields' => $this->fields($locale, (string) $row->title, (string) ($row->category_label ?? ''), (string) $row->summary, $this->blockText($row->content_blocks))];
            }
        }

        return $documents;
    }

    /**
     * Every question of the published FAQ page: the shared questions and the question blocks written on the page itself.
     *
     * @return list<Document>
     */
    private function faq(string $locale): array
    {
        $page = DB::table('page_translations as t')->join('pages as p', 'p.id', '=', 't.page_id')
            ->where('p.status', PublicationStatus::Published->value)->whereNotNull('p.published_at')->where('p.kind', FaqItems::PAGE_KIND)
            ->where('t.locale', $locale)->where('t.is_ready', true)->orderBy('p.id')->first(['p.id', 't.content_blocks']);
        $url = $page === null ? null : ($this->paths('page_id', [$page->id], $locale)[(int) $page->id] ?? null);

        if ($page === null || $url === null) {
            return [];
        }

        $blocks = json_decode((string) $page->content_blocks, true);
        $documents = [];

        foreach ([...$this->questions->in($locale), ...PageBlocks::faqItems(is_array($blocks) ? $blocks : [])] as $item) {
            $documents[$item['question']] ??= ['name' => $item['question'], 'url' => $url, 'fields' => $this->fields($locale, $item['question'], '', '', RichText::plain($item['answer']))];
        }

        return array_values($documents);
    }

    /**
     * @return list<Document>
     */
    private function shopPages(string $locale): array
    {
        $documents = [];

        /** @var array<string, array{title: string, summary: string}> $pages */
        $pages = config('search.store_pages');

        foreach ($pages as $key => $texts) {
            $title = (string) Lang::get($texts['title'], [], $locale);
            $keywords = (string) Lang::get('search_pages.'.str_replace('.', '_', $key), [], $locale);
            $documents[] = ['name' => $title, 'url' => $this->storePages->path($key, $locale), 'fields' => $this->fields($locale, $title, $keywords, (string) Lang::get($texts['summary'], [], $locale))];
        }

        return $documents;
    }

    /**
     * Legal texts only as their published version of the language shows them (ADR-0752).
     *
     * @return list<Document>
     */
    private function legalTexts(string $locale): array
    {
        $documents = [];

        foreach (array_keys(config()->array('legal.pages')) as $code) {
            $link = $this->legal->link((string) $code, $locale);
            $page = $link === null ? null : $this->legal->find((string) $code, $locale);

            if ($link !== null && $page !== null) {
                $documents[] = ['name' => $link['label'], 'url' => $link['url'], 'fields' => $this->fields($locale, $link['label'], '', '', RichText::plain($page['body']))];
            }
        }

        return $documents;
    }
}
