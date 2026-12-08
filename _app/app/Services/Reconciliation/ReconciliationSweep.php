<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Contracts\ReconciliationCheck;
use Throwable;

/**
 * Runs several checks; one broken report never stops the others.
 */
final readonly class ReconciliationSweep
{
    public function __construct(private ReconciliationRunner $runner) {}

    /**
     * @param  array<string, ReconciliationCheck>  $checks
     * @return array<string, int|null> check key => differences found, null when the check itself failed
     */
    public function run(array $checks): array
    {
        $results = [];

        foreach ($checks as $key => $check) {
            try {
                $results[$key] = $this->runner->run($check);
            } catch (Throwable $exception) {
                report($exception);
                $results[$key] = null;
            }
        }

        return $results;
    }
}
