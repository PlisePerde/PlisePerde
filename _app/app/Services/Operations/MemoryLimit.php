<?php

declare(strict_types=1);

namespace App\Services\Operations;

/**
 * Raises the PHP memory limit of the running process to a floor, never lowers it. Heavy jobs (PDF rendering, the outbox relay)
 * call it themselves so a host left on the 128M default still finishes them; a limit of -1 (unlimited) is always kept.
 */
final readonly class MemoryLimit
{
    public function atLeast(string $floor): void
    {
        $current = $this->bytes(ini_get('memory_limit'));

        if ($current === -1 || $current >= $this->bytes($floor)) {
            return;
        }

        ini_set('memory_limit', $floor);
    }

    /** Converts a php.ini size such as `512M`, `1G` or `-1` to bytes. */
    public function bytes(string $value): int
    {
        $value = trim($value);

        if ($value === '-1') {
            return -1;
        }

        $number = (int) $value;

        return match (substr($value, -1)) {
            'G', 'g' => $number << 30,
            'M', 'm' => $number << 20,
            'K', 'k' => $number << 10,
            default => $number,
        };
    }
}
