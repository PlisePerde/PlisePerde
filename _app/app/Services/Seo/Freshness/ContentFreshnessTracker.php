<?php

declare(strict_types=1);

namespace App\Services\Seo\Freshness;

use App\Models\ContentFreshness;
use App\Services\Seo\IndexNow;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;

/**
 * Keeps `lastmod` honest (SR-07): the date of an address moves only when the fingerprint of its indexed content changes. A first
 * sighting takes the content's own date; a later change takes now and tells IndexNow about the address (SR-21).
 */
final readonly class ContentFreshnessTracker
{
    public function __construct(private IndexNow $indexNow) {}

    public function observe(string $type, string $key, string $locale, string $fingerprint, ?CarbonInterface $firstDate, ?string $url = null): CarbonInterface
    {
        $target = ['target_type' => $type, 'target_key' => $key, 'locale' => $locale];
        $row = ContentFreshness::query()->where($target)->first();

        if (! $row instanceof ContentFreshness) {
            try {
                return ContentFreshness::query()->create([...$target, 'fingerprint' => $fingerprint, 'modified_at' => $firstDate ?? Carbon::now()])->modified_at;
            } catch (UniqueConstraintViolationException) {
                // Two requests saw the address for the first time together; the first row is the answer.
                return ContentFreshness::query()->where($target)->firstOrFail()->modified_at;
            }
        }

        if (hash_equals($row->fingerprint, $fingerprint)) {
            return $row->modified_at;
        }

        $row->update(['fingerprint' => $fingerprint, 'modified_at' => Carbon::now()]);

        if ($url !== null) {
            $this->indexNow->queue([$url]);
        }

        return $row->modified_at;
    }
}
