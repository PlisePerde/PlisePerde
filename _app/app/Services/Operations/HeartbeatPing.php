<?php

declare(strict_types=1);

namespace App\Services\Operations;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Tells an outside "cron monitor" that the scheduler ran (monitoring.md, stopped cron): the one problem the application
 * cannot report itself, because everything that would report it runs from the same cron. Off without an address.
 */
final class HeartbeatPing
{
    public function send(): void
    {
        $url = (string) config('ops.heartbeat.ping_url');

        if ($url === '') {
            return;
        }

        try {
            Http::timeout(config()->integer('ops.heartbeat.ping_timeout_seconds'))->get($url)->throw();
        } catch (Throwable $exception) {
            // The address may carry a secret token: only the fact is logged.
            Log::warning('The outside heartbeat address could not be reached.', ['error' => class_basename($exception)]);
        }
    }
}
