<?php

declare(strict_types=1);

namespace App\Services\Cache;

use Closure;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Events\TransactionRolledBack;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Carbon;

/**
 * Answers that are read many times while one page is built (the starting price of a product, the footer links, the menus) are
 * looked up once and shared for the rest of the request (AC-PERF-05). Nothing outlives the request, the job or the command, and
 * nothing survives a change: every write this process sends to the database, a rolled back transaction and a moved clock empty the
 * memo, so a value read after a change is always read again. Filling the cache or the session changes no answer: those tables are left
 * out (a cache version bump drops its own key with forget()), or a cold page would lose the memo at every entry it stores.
 */
#[Singleton]
final class RequestMemo
{
    private const string WRITE_PATTERN = '/^\s*(insert|update|delete|replace|truncate|alter|create|drop)\b/i';

    private const string BOOKKEEPING_PATTERN = '/^\s*(?:insert(?:\s+or\s+\w+|\s+ignore)?\s+into|update|delete\s+from)\s+["`]?(?:cache|cache_locks|sessions)["`]?\s/i';

    /** @var array<string, mixed> */
    private array $values = [];

    private ?int $clock = null;

    public function __construct(Dispatcher $events)
    {
        $flush = function (): void {
            $this->flush();
        };

        $events->listen([RequestHandled::class, JobProcessing::class, JobProcessed::class, CommandStarting::class, TransactionRolledBack::class], $flush);
        $events->listen(QueryExecuted::class, function (QueryExecuted $query): void {
            if ($this->values !== [] && preg_match(self::WRITE_PATTERN, $query->sql) === 1 && preg_match(self::BOOKKEEPING_PATTERN, $query->sql) !== 1) {
                $this->flush();
            }
        });
    }

    /**
     * @template TValue
     *
     * @param  Closure(): TValue  $lookup
     * @return TValue
     */
    public function remember(string $key, Closure $lookup): mixed
    {
        $clock = Carbon::hasTestNow() ? Carbon::now()->getTimestamp() : null;

        if ($clock !== $this->clock) {
            $this->flush();
            $this->clock = $clock;
        }

        if (! array_key_exists($key, $this->values)) {
            $this->values[$key] = $lookup();
        }

        return $this->values[$key];
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->values);
    }

    /** Drops one answer, for a value whose change is announced to the memo by its writer (a cache version bump). */
    public function forget(string $key): void
    {
        unset($this->values[$key]);
    }

    public function flush(): void
    {
        $this->values = [];
    }
}
