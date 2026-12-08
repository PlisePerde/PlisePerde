<?php

declare(strict_types=1);

namespace App\Services\Search;

use Illuminate\Support\Facades\Cache;

/**
 * Server-side timing of the live suggestions (ARA-58): the most recent measurements are kept in the cache and their p95
 * is what monitoring compares with the target. A lost write under load only drops one sample.
 */
final class SearchLatency
{
    private const float PERCENTILE = 0.95;

    private const string KEY = 'search:latency-samples';

    private const int KEEP_SECONDS = 86400;

    public function record(float $milliseconds): void
    {
        $samples = $this->samples();
        $samples[] = round($milliseconds, 1);

        Cache::put(self::KEY, array_slice($samples, -config()->integer('search.latency.sample_size')), self::KEEP_SECONDS);
    }

    /**
     * @return array{samples: int, p95_ms: float|null} p95 is null until `search.latency.min_samples` were measured
     */
    public function summary(): array
    {
        $samples = $this->samples();
        $count = count($samples);

        if ($count < config()->integer('search.latency.min_samples')) {
            return ['samples' => $count, 'p95_ms' => null];
        }

        sort($samples);

        return ['samples' => $count, 'p95_ms' => $samples[(int) ceil($count * self::PERCENTILE) - 1]];
    }

    /**
     * @return list<float>
     */
    private function samples(): array
    {
        $stored = Cache::get(self::KEY, []);

        return is_array($stored) ? array_values(array_map(floatval(...), array_filter($stored, is_numeric(...)))) : [];
    }
}
