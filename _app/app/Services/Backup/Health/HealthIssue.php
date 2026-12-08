<?php

declare(strict_types=1);

namespace App\Services\Backup\Health;

use App\Services\Backup\BackupDestinations;

final readonly class HealthIssue
{
    /**
     * `$detail` is written in the application language; `$technical` is a raw message of a tool (an exception class, an upload
     * error) that only logs and alerts carry, never a panel line.
     */
    public function __construct(public string $type, public string $destination, public string $code, public string $detail, public ?string $technical = null, public ?int $ageHours = null) {}

    public function line(): string
    {
        $detail = $this->technical === null ? $this->detail : $this->detail.'; '.$this->technical;

        return trim($this->type.' @ '.$this->destination.': '.$this->code.' — '.$detail, ' @:—');
    }

    /**
     * The line the panel shows: type, destination and failure in the panel language (the plain line() stays for logs and alerts).
     */
    public function displayLine(): string
    {
        $subject = array_filter([
            $this->type === '' ? '' : $this->translated('backup.page.types.'.$this->type, $this->type),
            $this->destination === '' ? '' : BackupDestinations::label($this->destination),
        ], static fn (string $part): bool => $part !== '');

        return __('backup_health.line', [
            'subject' => implode(' · ', $subject),
            'problem' => $this->translated('backup_health.codes.'.$this->code, $this->code),
            'detail' => $this->detail,
        ]);
    }

    private function translated(string $key, string $fallback): string
    {
        $text = (string) __($key);

        return $text === $key ? $fallback : $text;
    }
}
