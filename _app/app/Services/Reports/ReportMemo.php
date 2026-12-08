<?php

declare(strict_types=1);

namespace App\Services\Reports;

use Closure;

/**
 * Keeps a report's figures for the length of one request, so several widgets of the same page ask the service once.
 * Registered as a scoped binding: every request (and every queued job) starts empty.
 */
final class ReportMemo
{
    /** @var array<string, mixed> */
    private array $results = [];

    /**
     * @template TValue
     *
     * @param  Closure(): TValue  $resolve
     * @return TValue
     */
    public function remember(string $key, Closure $resolve): mixed
    {
        if (! array_key_exists($key, $this->results)) {
            $this->results[$key] = $resolve();
        }

        return $this->results[$key];
    }
}
