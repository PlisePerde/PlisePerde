<?php

declare(strict_types=1);

namespace App\Services\Operations\Health\Probes;

use App\Contracts\HealthProbe;
use App\Services\Operations\Health\HealthFinding;
use App\Services\Search\SearchLatency;
use Illuminate\Support\Facades\DB;

/**
 * The live suggestions' server time against its target (ARA-58), and the point where the plain LIKE search of v1 should
 * get a FULLTEXT index: more products or a slower p95 than the Q-112 limits (ARA-03, ADR-0146).
 */
final readonly class SearchProbe implements HealthProbe
{
    public function __construct(private SearchLatency $searchLatency) {}

    public function needsDatabase(): bool
    {
        return true;
    }

    public function findings(): array
    {
        $findings = [];
        $p95 = $this->searchLatency->summary()['p95_ms'];

        if ($p95 !== null && $p95 > config()->integer('search.latency.target_p95_ms')) {
            $findings[] = new HealthFinding(HealthFinding::P2, 'search_latency', 'Search suggestions p95 is '.$p95.' ms (target '.config()->integer('search.latency.target_p95_ms').' ms).');
        }

        $products = DB::table('products')->where('status', 'published')->count();

        if ($products > config()->integer('search.latency.fulltext_product_count') || ($p95 !== null && $p95 > config()->integer('search.latency.fulltext_p95_ms'))) {
            $findings[] = new HealthFinding(HealthFinding::P2, 'search_index_threshold', 'The search passed the FULLTEXT threshold of Q-112 ('.$products.' published products, p95 '.($p95 ?? 'not measured').' ms): plan the index.');
        }

        return $findings;
    }
}
