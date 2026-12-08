<?php

declare(strict_types=1);

namespace App\Services\Security\Crawlers;

use App\Services\Cache\FailSoftCache;
use App\Services\Localization\TurkishText;
use Illuminate\Http\Request;

/**
 * Tells a real search engine crawler from a visitor that only claims to be one (CRW-11): the user agent selects the engine,
 * reverse and forward DNS of the address prove it. DNS is asked only for requests that claim to be a crawler.
 */
final readonly class VerifiedCrawlers
{
    public function __construct(private DnsLookup $dns, private FailSoftCache $cache, private TurkishText $text) {}

    public function isVerified(Request $request): bool
    {
        $address = (string) $request->ip();
        $suffixes = $this->claimedSuffixes((string) $request->userAgent());

        if ($suffixes === [] || filter_var($address, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        // Stored as 1/0: a cached "no" must not look like a missing entry.
        return $this->cache->remember(
            'crawler:'.hash('xxh3', $address.'|'.implode(',', $suffixes)),
            config()->integer('crawlers.verification_cache_seconds'),
            fn (): int => $this->resolvesWithin($address, $suffixes) ? 1 : 0,
        ) === 1;
    }

    /**
     * @return list<string>
     */
    private function claimedSuffixes(string $userAgent): array
    {
        /** @var array<string, array{agent: string, host_suffixes: list<string>}> $engines */
        $engines = config()->array('crawlers.verified');

        foreach ($engines as $engine) {
            if (preg_match($engine['agent'], $userAgent) === 1) {
                return $engine['host_suffixes'];
            }
        }

        return [];
    }

    /**
     * @param  list<string>  $suffixes
     */
    private function resolvesWithin(string $address, array $suffixes): bool
    {
        $host = $this->dns->hostOf($address);

        if ($host === null) {
            return false;
        }

        // Host names are ASCII; the Turkish-aware helper with the English rule keeps "I" as "i".
        $host = $this->text->lower(rtrim($host, '.'), 'en');

        if (! array_any($suffixes, static fn (string $suffix): bool => str_ends_with($host, $suffix))) {
            return false;
        }

        $packed = inet_pton($address);

        return array_any($this->dns->addressesOf($host), static fn (string $candidate): bool => inet_pton($candidate) === $packed);
    }
}
