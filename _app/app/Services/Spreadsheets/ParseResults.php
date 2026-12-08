<?php

declare(strict_types=1);

namespace App\Services\Spreadsheets;

use Illuminate\Support\Facades\Cache;

/**
 * Where a queued spreadsheet parse leaves its outcome for the screen that asked for it (SEC-55). Only plain arrays are
 * stored, because the cache refuses to unserialize objects. An outcome is read once.
 */
final class ParseResults
{
    private const string PREFIX = 'spreadsheet-parse:';

    /**
     * @param  array<string, mixed>  $result
     */
    public function put(string $ticket, array $result): void
    {
        Cache::put(self::PREFIX.$ticket, $result, now()->addMinutes(config()->integer('uploads.parse_result_ttl_minutes')));
    }

    /**
     * @return array<string, mixed>|null null while the parse is still waiting in the queue
     */
    public function pull(string $ticket): ?array
    {
        $result = Cache::pull(self::PREFIX.$ticket);

        return is_array($result) ? $result : null;
    }
}
