<?php

declare(strict_types=1);

namespace App\Services\Search;

use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Models\ProductTranslation;
use App\Services\Cache\FailSoftCache;
use App\Services\Catalog\SoldQuantities;
use App\Services\Localization\TurkishText;
use App\Services\Pricing\ProductAvailability;
use App\Settings\SearchSettings;
use Illuminate\Support\Facades\DB;

/**
 * Product search over the folded name column (name_folded), so "istanbul/İstanbul" and "isik/ışık" meet (CEV-03).
 * Ranking (ARA-28, weights in config/search.php): exact SKU, exact name, then prefix > word start > inside; a sellable product
 * and a product that sells well score higher. The text pass picks a pool; stock and sales are read for that pool only.
 * Words may be found without their ending (ARA-60). A product whose name does not hold every word is still found through its
 * category names, option values, tags and descriptions, and ranks below every name or stock code match (ARA-61).
 */
final readonly class ProductSearch
{
    /** Words shorter than this cannot be looked up by a word index, so a lone one is matched against the start of the title (ARA-14). */
    public const int INDEXABLE_WORD_LENGTH = 3;

    private const int SKU_LIMIT = 50;

    private const int NAME_LIMIT = 500;

    public function __construct(
        private TurkishText $text,
        private SearchSettings $settings,
        private SynonymExpander $synonyms,
        private ProductAvailability $availability,
        private SoldQuantities $sold,
        private SearchQuery $queries,
        private TextMatcher $matcher,
        private SearchCorpus $corpus,
    ) {}

    public function enoughCharacters(string $query): bool
    {
        return mb_strlen(trim($query)) >= $this->settings->suggest_min_chars;
    }

    /**
     * @param  int|null  $limit  results kept; the configured `search.max_results` when null
     * @param  bool  $expand  false looks for what was typed only, without synonym groups (the panel's comparison)
     * @return array<int, array{product_id: int, name: string, rank: int}> best matches first, published products only; rank is the 1-based position
     */
    public function find(string $query, string $locale, ?int $limit = null, bool $expand = true): array
    {
        $limited = $this->queries->limited($query);
        $folded = $this->text->fold($limited, $locale);

        if ($folded === '' || ! $this->enoughCharacters($query)) {
            return [];
        }

        $terms = $expand ? $this->synonyms->expand($folded, $locale) : [$folded];
        $skuProducts = $this->skuProducts($limited);
        $titlePrefixOnly = $this->isShortSingleWord($folded);

        $plan = $this->matcher->plan($terms, $locale);
        $rows = ProductTranslation::query()
            ->where('locale', $locale)
            ->where('is_ready', true)
            ->where(function ($query) use ($plan, $skuProducts, $titlePrefixOnly): void {
                foreach ($plan as $term) {
                    // Every word of the term must be in the name, in any order and with or without its ending; a word of two letters ("pl") counts as much as a long one (ARA-13).
                    $query->orWhere(function ($all) use ($term, $titlePrefixOnly): void {
                        foreach ($term['words'] as $forms) {
                            $all->where(static function ($any) use ($forms, $titlePrefixOnly): void {
                                foreach ($forms as $form) {
                                    // A query that is only one very short word looks at the start of the title (ARA-14); folded text has no LIKE wildcards.
                                    $any->orWhere('name_folded', 'like', ($titlePrefixOnly ? '' : '%').$form.'%');
                                }
                            });
                        }
                    });
                }

                if ($skuProducts !== []) {
                    $query->orWhereIn('product_id', array_keys($skuProducts));
                }
            })
            ->whereIn('product_id', Product::query()->where('status', PublicationStatus::Published)->select('id'))
            // Without an order the kept rows are arbitrary; shorter names are the closer matches, so they survive the cut.
            ->orderByRaw('length(name_folded)')->orderBy('product_id')
            ->limit(self::NAME_LIMIT)
            ->get();

        $candidates = [];
        $tier = (int) config()->array('search.weights')['name_tier'];

        foreach ($rows as $row) {
            $id = (int) $row->product_id;
            $candidates[$id] = ['product_id' => $id, 'name' => (string) $row->name, 'score' => $tier + $this->textScore((string) $row->name_folded, $plan, $skuProducts[$id] ?? null)];
        }

        if (! $titlePrefixOnly) {
            foreach ($this->corpus->in($locale)['products'] as $id => $product) {
                if (isset($candidates[$id])) {
                    continue;
                }

                $score = $this->matcher->score($plan, $product['fields']);

                if ($score > 0) {
                    // Never up to the tier of a name match, however many fields hold the words.
                    $candidates[$id] = ['product_id' => $id, 'name' => $product['name'], 'score' => min($tier - 1, $score)];
                }
            }
        }

        $candidates = array_values($candidates);

        usort($candidates, fn (array $a, array $b): int => ($b['score'] <=> $a['score']) ?: $this->text->compare($a['name'], $b['name'], $locale));

        return $this->rerank($candidates, $locale, $limit ?? config()->integer('search.max_results'));
    }

    /**
     * Products whose stock code matches what was typed (ARA-17): the whole code however its parts are written ("FORTE-1",
     * "forte1", "forte 1"), for a code-like entry (a digit or a hyphen) also its beginning, and for a lone word the codes that
     * start with it and a hyphen ("forte"). Only active variants count. Codes are stored upper-case, so the typed text is
     * upper-cased and the column is never transformed.
     *
     * @return array<int, 'exact'|'partial'> product id => how the code matched
     */
    private function skuProducts(string $typed): array
    {
        $upper = trim($this->text->upper($typed, 'en'));

        if (preg_match('/^[A-Z0-9][A-Z0-9 -]*$/', $upper) !== 1) {
            return [];
        }

        $codeLike = preg_match('/[0-9-]/', $upper) === 1;

        // Several words without a digit are words, not a code.
        if (! $codeLike && str_contains($upper, ' ')) {
            return [];
        }

        $joined = str_replace(' ', '', $upper);
        $codes = array_values(array_unique([
            str_replace(' ', '-', $upper),
            $joined,
            (string) preg_replace('/(?<=[A-Z])(?=[0-9])/', '-', $joined),
        ]));
        $startOf = $codeLike ? $codes : (strlen($upper) >= self::INDEXABLE_WORD_LENGTH ? [$upper.'-'] : []);
        $rows = DB::table('product_variants')->where('status', 'active')
            ->where(static function ($query) use ($codes, $startOf): void {
                $query->whereIn('sku_key', $codes);

                foreach ($startOf as $start) {
                    $query->orWhere('sku_key', 'like', $start.'%');
                }
            })
            ->orderByRaw('length(sku_key)')->orderBy('sku_key')
            ->limit(self::SKU_LIMIT)->get(['product_id', 'sku_key']);
        $found = [];

        foreach ($rows as $row) {
            $kind = in_array((string) $row->sku_key, $codes, true) ? 'exact' : 'partial';
            $id = (int) $row->product_id;

            if (($found[$id] ?? null) !== 'exact') {
                $found[$id] = $kind;
            }
        }

        return $found;
    }

    private function isShortSingleWord(string $folded): bool
    {
        return ! str_contains($folded, ' ') && mb_strlen($folded) < self::INDEXABLE_WORD_LENGTH;
    }

    /**
     * Text score of a name for the typed term and its synonyms: the typed term (position 0) beats a synonym with the same match kind.
     *
     * @param  list<array{phrase: string, penalty: int, words: list<list<string>>}>  $plan  the typed term first, then its synonyms
     */
    private function textScore(string $name, array $plan, ?string $skuMatch): int
    {
        $weights = config()->array('search.weights');
        $best = match ($skuMatch) {
            'exact' => (int) $weights['exact_sku'],
            'partial' => (int) $weights['partial_sku'],
            default => 0,
        };

        foreach ($plan as $term) {
            $phrase = $term['phrase'];
            $points = match (true) {
                $name === $phrase => (int) $weights['exact_name'],
                str_starts_with($name, $phrase) => (int) $weights['prefix'],
                str_contains($name, ' '.$phrase) => (int) $weights['word_start'],
                str_contains($name, $phrase) => (int) $weights['contains'],
                $this->holdsEveryWord($name, $term['words']) => (int) $weights['contains'],
                default => 0,
            };

            if ($points > 0) {
                $best = max($best, $points - $term['penalty']);
            }
        }

        return $best;
    }

    /**
     * @param  list<list<string>>  $words  the forms of every required word
     */
    private function holdsEveryWord(string $name, array $words): bool
    {
        return array_all($words, static fn (array $forms): bool => array_any($forms, static fn (string $form): bool => str_contains($name, $form)));
    }

    /**
     * The best `search.rerank_pool` text matches are weighed again by stock and sales; further matches keep their text order
     * behind them.
     *
     * @param  list<array{product_id: int, name: string, score: int}>  $candidates  best text score first
     * @return array<int, array{product_id: int, name: string, rank: int}>
     */
    private function rerank(array $candidates, string $locale, int $limit): array
    {
        $weights = config()->array('search.weights');
        $pool = array_slice($candidates, 0, config()->integer('search.rerank_pool'));
        $rest = array_slice($candidates, count($pool));
        $sold = $this->sold->for(array_column($pool, 'product_id'), config()->integer('search.sales_window_days'));

        $products = Product::query()->whereIn('id', array_column($pool, 'product_id'))->get()->keyBy('id');

        foreach ($pool as $index => $candidate) {
            $product = $products->get($candidate['product_id']);
            $pool[$index]['score'] += ($product instanceof Product && $this->inStock($product) ? (int) $weights['in_stock'] : 0)
                + min((int) $weights['sales_cap'], ($sold[$candidate['product_id']] ?? 0) * (int) $weights['per_sold_unit']);
        }

        usort($pool, fn (array $a, array $b): int => ($b['score'] <=> $a['score']) ?: $this->text->compare($a['name'], $b['name'], $locale));

        $results = [];

        foreach (array_slice([...$pool, ...$rest], 0, max(0, $limit)) as $position => $candidate) {
            $results[] = ['product_id' => $candidate['product_id'], 'name' => $candidate['name'], 'rank' => $position + 1];
        }

        return $results;
    }

    /**
     * Stock only orders the results, so a short-lived answer per product is enough: a live search types many queries in a row and
     * the answer behind it walks price, configuration and stock tables (the product page itself always reads the live answer).
     */
    private function inStock(Product $product): bool
    {
        return app(FailSoftCache::class)->remember('search:in-stock:'.$product->id, config()->integer('search.stock_cache_seconds'), fn (): bool => $this->availability->isInStock($product));
    }
}
