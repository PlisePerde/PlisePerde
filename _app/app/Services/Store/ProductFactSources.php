<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Services\Cache\RequestMemo;
use Illuminate\Support\Facades\DB;

/**
 * The two small tables the facts row and the structured data both read, a made-to-measure package and the tags of the page's language, fetched with one
 * query per request (the product page keeps a query ceiling).
 */
final readonly class ProductFactSources
{
    public function __construct(private RequestMemo $memo) {}

    /**
     * @return array{packaging: \stdClass|null, tags: list<string>}
     */
    public function of(int $productId, ?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        return $this->memo->remember('product-fact-sources:'.$productId.':'.$locale, fn (): array => $this->read($productId, $locale));
    }

    /**
     * @return array{packaging: \stdClass|null, tags: list<string>}
     */
    private function read(int $productId, string $locale): array
    {
        $packaging = DB::table('product_packaging')->where('product_id', $productId)
            ->select(DB::raw("'packaging' as kind"), 'section_width_mm', 'section_height_mm', 'base_weight_g', 'weight_per_m2_g', DB::raw('NULL as tag'));
        $rows = DB::table('product_tags')->where('product_id', $productId)->where('locale', $locale)
            ->select(DB::raw("'tag' as kind"), DB::raw('0 as section_width_mm'), DB::raw('0 as section_height_mm'), DB::raw('0 as base_weight_g'), DB::raw('0 as weight_per_m2_g'), 'tag')
            ->unionAll($packaging)->get();
        $tags = $rows->where('kind', 'tag')->pluck('tag')->map(strval(...))->all();
        (new \Collator('tr'))->sort($tags);

        return ['packaging' => $rows->firstWhere('kind', 'packaging'), 'tags' => array_values($tags)];
    }
}
