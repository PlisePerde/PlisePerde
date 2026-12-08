<?php

declare(strict_types=1);

namespace App\Services\Seo;

use Carbon\CarbonInterface;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Carbon;

/**
 * The last audit of the SEO report, kept in the cache (SEO-02-0130, seo.md §3.3). The audit reads every product, page and post, so
 * it runs in the queue (`BuildSeoReport`) and the report page only reads this snapshot.
 *
 * @phpstan-type Finding array{problem: string, locale: string, type: string, id: int, name: string}
 */
final readonly class SeoReportSnapshot
{
    private const string KEY = 'seo:report-snapshot';

    public function __construct(private Repository $cache, private SeoAudit $audit) {}

    /**
     * Runs the audit for every language and keeps the result; the caller is the queued job.
     */
    public function build(): void
    {
        $this->cache->forever(self::KEY, ['built_at' => Carbon::now('UTC')->toIso8601String(), 'findings' => $this->audit->findings()]);
    }

    /**
     * @return list<Finding>|null null while no audit has been built
     */
    public function findings(?string $locale): ?array
    {
        $snapshot = $this->read();

        if ($snapshot === null) {
            return null;
        }

        return $locale === null ? $snapshot['findings'] : array_values(array_filter($snapshot['findings'], static fn (array $finding): bool => $finding['locale'] === $locale));
    }

    public function builtAt(): ?CarbonInterface
    {
        $snapshot = $this->read();

        return $snapshot === null ? null : Carbon::parse($snapshot['built_at']);
    }

    public function forget(): void
    {
        $this->cache->forget(self::KEY);
    }

    /**
     * @return array{built_at: string, findings: list<Finding>}|null
     */
    private function read(): ?array
    {
        $snapshot = $this->cache->get(self::KEY);

        if (! is_array($snapshot) || ! is_string($snapshot['built_at'] ?? null) || ! is_array($snapshot['findings'] ?? null) || ! array_is_list($snapshot['findings'])) {
            return null;
        }

        return ['built_at' => $snapshot['built_at'], 'findings' => $snapshot['findings']];
    }
}
