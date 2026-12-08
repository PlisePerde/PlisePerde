<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Services\Localization\Locales;
use App\Services\Routing\AdminPath;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Counts storefront 404s per path (SEO-43…45). It stores the path without its query, the language, counters, the
 * referring host and nothing about the person: no IP address, no user agent, no user. Assets, technical endpoints, the admin
 * path and well known attack probes are never written, and the number of distinct new paths per minute is capped.
 */
final readonly class NotFoundRecorder
{
    private const int PATH_MAX = 512;

    /** A minute bucket is counted for two minutes, so the last increments of a minute never meet a bucket that has just expired. */
    private const int MINUTE_BUCKET_SECONDS = 120;

    public function __construct(private AdminPath $adminPath, private Locales $locales) {}

    public function record(Request $request): void
    {
        if ($request->method() !== 'GET' && $request->method() !== 'HEAD') {
            return;
        }

        $path = $this->normalise($request->getPathInfo());

        if ($path === null || $this->ignored($path)) {
            return;
        }

        try {
            $this->write($path, $request);
        } catch (Throwable $exception) {
            // Counting must never turn a 404 into a 500; the failure is still reported.
            report($exception);
        }
    }

    /**
     * Deletes the counters nobody needs any more: paths not seen for `$days` days and paths resolved longer ago than that
     * (docs/04-database/data-retention.md). A path that breaks again simply starts a new counter.
     *
     * @return int rows deleted
     */
    public function prune(int $days): int
    {
        $cutoff = now()->subDays($days);

        return DB::table('not_found_hits')->where(static fn ($query) => $query->where('last_seen_at', '<', $cutoff)->orWhere('resolved_at', '<', $cutoff))->delete();
    }

    private function write(string $path, Request $request): void
    {
        $key = hash('sha256', $path);
        $bot = preg_match(config()->string('seo.bot_user_agent_pattern'), (string) $request->userAgent()) === 1;
        $now = now();
        $host = $this->referrerHost($request);
        $existing = DB::table('not_found_hits')->where('path_key', $key)->first();

        if ($existing !== null) {
            $this->count($key, $bot, $host, $now);

            return;
        }

        $bucket = 'not-found-new:'.$now->format('YmdHi');
        Cache::add($bucket, 0, self::MINUTE_BUCKET_SECONDS);

        if (Cache::increment($bucket) > config()->integer('seo.not_found_log_max_per_minute')) {
            return;
        }

        $inserted = DB::table('not_found_hits')->insertOrIgnore([
            'path_key' => $key, 'path' => $path, 'locale' => $this->locale($path), 'hit_count' => $bot ? 0 : 1, 'bot_hit_count' => $bot ? 1 : 0,
            'first_seen_at' => $now, 'last_seen_at' => $now, 'last_referrer_host' => $host, 'created_at' => $now, 'updated_at' => $now,
        ]);

        // A concurrent first request won the insert: this hit is counted on its row instead of being lost.
        if ($inserted === 0) {
            $this->count($key, $bot, $host, $now);
        }
    }

    private function count(string $key, bool $bot, ?string $host, CarbonInterface $now): void
    {
        DB::table('not_found_hits')->where('path_key', $key)->update([
            'hit_count' => DB::raw('hit_count + '.($bot ? 0 : 1)), 'bot_hit_count' => DB::raw('bot_hit_count + '.($bot ? 1 : 0)),
            'last_seen_at' => $now, 'last_referrer_host' => $host ?? DB::raw('last_referrer_host'), 'updated_at' => $now,
        ]);
    }

    private function normalise(string $path): ?string
    {
        $path = '/'.trim($path, '/');

        if ($path === '/' || strlen($path) > self::PATH_MAX || ! mb_check_encoding($path, 'UTF-8')) {
            return null;
        }

        return str_contains(Str::afterLast($path, '/'), '.') ? $path : $path.'/';
    }

    private function ignored(string $path): bool
    {
        $admin = '/'.trim($this->adminPath->current(), '/');

        if ($path === $admin.'/' || str_starts_with($path, $admin.'/')) {
            return true;
        }

        foreach (config()->array('seo.not_found_ignored_prefixes') as $prefix) {
            if (str_starts_with($path, (string) $prefix)) {
                return true;
            }
        }

        foreach (config()->array('seo.not_found_ignored_patterns') as $pattern) {
            if (preg_match((string) $pattern, rtrim($path, '/')) === 1) {
                return true;
            }
        }

        return false;
    }

    private function locale(string $path): ?string
    {
        $first = explode('/', trim($path, '/'))[0];

        return strlen($first) === 2 && $this->locales->isActive($first) ? $first : null;
    }

    private function referrerHost(Request $request): ?string
    {
        $host = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);

        return is_string($host) && $host !== '' ? mb_substr(Str::lower($host), 0, 255) : null;
    }
}
