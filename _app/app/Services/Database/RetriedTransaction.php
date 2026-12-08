<?php

declare(strict_types=1);

namespace App\Services\Database;

use Closure;
use Illuminate\Contracts\Database\ConcurrencyErrorDetector;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Runs one whole business transaction and, after a deadlock or a lock wait timeout rolled it back, runs all of it again, a
 * limited number of times with a growing wait (database contract, "MySQL deadlock ve timeout"; KUY-12). Any other error reaches
 * the caller at once. The work must hold nothing but database writes and after-commit hooks, so that running it again is safe.
 * Inside a surrounding transaction nothing is repeated: the engine may have rolled the outer one back, so only its owner can.
 */
final readonly class RetriedTransaction
{
    public function __construct(private ConcurrencyErrorDetector $detector) {}

    /**
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    public function run(Closure $work): mixed
    {
        $outer = DB::transactionLevel();

        return retry(
            array_values(array_map(intval(...), config()->array('transactions.retry_delays_ms'))),
            static fn (): mixed => DB::transaction($work),
            when: fn (Throwable $error): bool => $outer === 0 && $this->detector->causedByConcurrencyError($error),
        );
    }
}
