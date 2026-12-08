<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Contracts\ReconciliationCheck;
use InvalidArgumentException;

/**
 * The checks of `config('reconciliation.checks')`, built on demand.
 */
final class ReconciliationChecks
{
    /**
     * @return array<string, ReconciliationCheck> keyed by check key
     */
    public function all(): array
    {
        $checks = [];

        foreach (config()->array('reconciliation.checks') as $class) {
            $check = is_string($class) ? app($class) : null;

            if (! $check instanceof ReconciliationCheck) {
                throw new InvalidArgumentException('config reconciliation.checks must list ReconciliationCheck classes.');
            }

            $checks[$check->key()] = $check;
        }

        return $checks;
    }
}
