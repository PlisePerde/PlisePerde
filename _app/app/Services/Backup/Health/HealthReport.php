<?php

declare(strict_types=1);

namespace App\Services\Backup\Health;

final readonly class HealthReport
{
    /**
     * @param  list<HealthIssue>  $issues  failures that raise the alert mail
     * @param  list<string>  $warnings  notes that never fail the check
     */
    public function __construct(public array $issues, public array $warnings) {}

    public function healthy(): bool
    {
        return $this->issues === [];
    }

    /**
     * @return list<string>
     */
    public function issueLines(): array
    {
        return array_map(static fn (HealthIssue $issue): string => $issue->line(), $this->issues);
    }

    /**
     * @return list<string> the issues in the panel language
     */
    public function displayLines(): array
    {
        return array_map(static fn (HealthIssue $issue): string => $issue->displayLine(), $this->issues);
    }
}
