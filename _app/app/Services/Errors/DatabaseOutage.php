<?php

declare(strict_types=1);

namespace App\Services\Errors;

use Illuminate\Contracts\Database\LostConnectionDetector;
use PDOException;
use Throwable;

/**
 * Tells a database that cannot be reached apart from a broken query: the first is a temporary outage and answers 503 with
 * Retry-After so search engines keep the address (error-empty-states.md §6), the second stays a 500.
 */
final readonly class DatabaseOutage
{
    /** SQLSTATE / driver codes of "no server to talk to": refused or unreachable (2002), cannot connect (2003), gone away (2006), lost (2013), too many connections (1040). */
    private const array CONNECTION_CODES = [1040, 2002, 2003, 2006, 2013];

    public function __construct(private LostConnectionDetector $lost) {}

    public function matches(Throwable $exception): bool
    {
        for ($current = $exception; $current instanceof Throwable; $current = $current->getPrevious()) {
            if ($current instanceof PDOException && (in_array((int) ($current->errorInfo[1] ?? $current->getCode()), self::CONNECTION_CODES, true) || $this->lost->causedByLostConnection($current))) {
                return true;
            }
        }

        return false;
    }
}
