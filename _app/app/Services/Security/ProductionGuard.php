<?php

declare(strict_types=1);

namespace App\Services\Security;

use RuntimeException;

/**
 * Refuses to run in production with debug output on, with the staff two-factor requirement off, or with a session cookie that
 * may travel over plain HTTP, or with the audit log switched off (AC-SEC-11, ERR-04, GVN-02, SEC-71).
 */
final class ProductionGuard
{
    private const array VOLATILE_CACHE_DRIVERS = ['array', 'null'];

    public function assertSafe(bool $isProduction, bool $debug, bool $mfaRequired = true, bool $secureCookie = true, string $cacheDriver = 'database', bool $auditLog = true): void
    {
        if (! $isProduction) {
            return;
        }

        if ($debug) {
            throw new RuntimeException('APP_DEBUG must be false in production.');
        }

        if (! $mfaRequired) {
            throw new RuntimeException('ADMIN_MFA_REQUIRED must stay on in production.');
        }

        if (! $secureCookie) {
            throw new RuntimeException('SESSION_SECURE_COOKIE must be on in production.');
        }

        // The audit trail cannot be switched off (SEC-71).
        if (! $auditLog) {
            throw new RuntimeException('ACTIVITYLOG_ENABLED must stay on in production.');
        }

        // Once-a-day markers and idempotency locks live in the cache; a store that forgets between processes would send twice.
        if (in_array($cacheDriver, self::VOLATILE_CACHE_DRIVERS, true)) {
            throw new RuntimeException('CACHE_STORE must be a persistent store in production.');
        }
    }
}
