<?php

declare(strict_types=1);

namespace App\Services\Backup\Restore;

/**
 * Times named phases so a rehearsal can report the measured RTO.
 */
final class PhaseTimer
{
    /** @var array<string, float> */
    private array $seconds = [];

    /**
     * @template T
     *
     * @param  callable(): T  $phase
     * @return T
     */
    public function measure(string $name, callable $phase): mixed
    {
        $start = microtime(true);

        try {
            return $phase();
        } finally {
            $this->seconds[$name] = round(microtime(true) - $start, 3);
        }
    }

    /**
     * @return array<string, float>
     */
    public function all(): array
    {
        return [...$this->seconds, 'total' => round(array_sum($this->seconds), 3)];
    }
}
