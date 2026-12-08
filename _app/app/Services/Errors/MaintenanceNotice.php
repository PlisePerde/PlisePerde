<?php

declare(strict_types=1);

namespace App\Services\Errors;

use App\Services\Maintenance\ReturnMoment;
use App\Settings\MaintenanceSettings;
use Throwable;

/**
 * Maintenance message and expected return time for the 503 page; null values when settings are unreachable (ERR-12).
 */
final class MaintenanceNotice
{
    /**
     * @return array{message: string|null, expected_return_at: string|null}
     */
    public function resolve(string $locale): array
    {
        try {
            $settings = app(MaintenanceSettings::class);

            return [
                'message' => $settings->message[$locale] ?? null,
                'expected_return_at' => $settings->expected_return_at,
            ];
        } catch (Throwable) {
            return ['message' => null, 'expected_return_at' => null];
        }
    }

    /**
     * Seconds a crawler or browser should wait before trying again (CRW-10): the time left until the announced return, never less
     * than a minute and never more than a day, or the configured default when no return time is set or the settings cannot be read.
     */
    public function retryAfterSeconds(): int
    {
        $default = config()->integer('store.retry_after_seconds');

        try {
            $at = app(MaintenanceSettings::class)->expected_return_at;
        } catch (Throwable) {
            return $default;
        }

        if ($at === null || $at === '') {
            return $default;
        }

        try {
            $seconds = (int) now()->diffInSeconds(ReturnMoment::parse($at), false);
        } catch (Throwable) {
            return $default;
        }

        return $seconds <= 0 ? $default : max(60, min(86400, $seconds));
    }
}
