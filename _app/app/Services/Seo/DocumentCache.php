<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Data\Seo\CachedDocument;
use App\Services\Cache\PublicContentStamp;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Server cache of the generated technical files (sitemaps, robots.txt, llms.txt, llms-full.txt; SR-01, AI-16). A copy is kept
 * per content version and for `seo.documents.ttl_seconds` at most; the last good copy is kept apart so a failure while building
 * (a database error) still serves the previous text instead of an empty or broken file.
 */
final readonly class DocumentCache
{
    private const string PREFIX = 'seo-doc:';

    private const string LAST_PREFIX = 'seo-doc-last:';

    public function __construct(private PublicContentStamp $stamp) {}

    /**
     * @param  \Closure(): array{body: string, modified: CarbonInterface|null}  $build
     * @return CachedDocument|null null only when building failed and no earlier copy exists
     */
    public function remember(string $name, \Closure $build): ?CachedDocument
    {
        return $this->current($name) ?? $this->rebuild($name, $build);
    }

    /**
     * The copy of the current content version, or null when it has to be built.
     */
    public function current(string $name): ?CachedDocument
    {
        return $this->hydrate(Cache::get($this->key($name)));
    }

    public function lastGood(string $name): ?CachedDocument
    {
        return $this->hydrate(Cache::get(self::LAST_PREFIX.$name));
    }

    /**
     * @param  \Closure(): array{body: string, modified: CarbonInterface|null}  $build
     */
    public function rebuild(string $name, \Closure $build): ?CachedDocument
    {
        // The version is read before building: a change that lands while building leaves this copy under the old version.
        $key = $this->key($name);

        try {
            $built = $build();
        } catch (Throwable $exception) {
            report($exception);

            return $this->lastGood($name);
        }

        $last = $this->lastGood($name);
        $modified = $built['modified'] ?? ($last instanceof CachedDocument && $last->body === $built['body'] ? $last->modified : Carbon::now());
        $stored = ['body' => $built['body'], 'modified' => $modified->getTimestamp()];

        Cache::put($key, $stored, config()->integer('seo.documents.ttl_seconds'));
        Cache::forever(self::LAST_PREFIX.$name, $stored);

        return $this->hydrate($stored);
    }

    private function key(string $name): string
    {
        return self::PREFIX.$name.':'.hash('xxh3', $this->stamp->value());
    }

    private function hydrate(mixed $stored): ?CachedDocument
    {
        return is_array($stored) && is_string($stored['body'] ?? null) && is_int($stored['modified'] ?? null)
            ? new CachedDocument($stored['body'], Carbon::createFromTimestampUTC($stored['modified']))
            : null;
    }
}
