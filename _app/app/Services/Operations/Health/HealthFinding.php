<?php

declare(strict_types=1);

namespace App\Services\Operations\Health;

/**
 * One failed probe. `code` is the metric id of monitoring.md section 3 (M2, M13, M18) or a short name. The severity decides
 * the routing (monitoring.md section 5): P1 mail now, P2 mail and panel notice, P3 panel notice and weekly digest.
 */
final readonly class HealthFinding
{
    public const string P1 = 'P1';

    public const string P2 = 'P2';

    public const string P3 = 'P3';

    public function __construct(public string $severity, public string $code, public string $message) {}

    public function line(): string
    {
        return '['.$this->severity.'] '.$this->code.' '.$this->message;
    }
}
