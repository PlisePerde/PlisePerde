<?php

declare(strict_types=1);

namespace App\Services\Backup\Drive;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Remembers the last upload attempt and the last success in a small JSON file next to the local backups
 * (`ops_backup.drive.state_file`), so the schedule, the health check and the admin page need no call to Google.
 */
final readonly class DriveState
{
    public function recordSuccess(string $fileName, CarbonImmutable $at): void
    {
        $this->write(['last_attempt_at' => $at->toIso8601String(), 'last_success_at' => $at->toIso8601String(), 'last_file' => $fileName, 'last_error' => null]);
    }

    public function recordFailure(string $error, CarbonImmutable $at): void
    {
        $this->write(['last_attempt_at' => $at->toIso8601String(), 'last_error' => $error]);
    }

    public function lastSuccessAt(): ?CarbonImmutable
    {
        return $this->time('last_success_at');
    }

    public function lastAttemptAt(): ?CarbonImmutable
    {
        return $this->time('last_attempt_at');
    }

    public function lastFile(): ?string
    {
        return $this->text('last_file');
    }

    public function lastError(): ?string
    {
        return $this->text('last_error');
    }

    private function time(string $key): ?CarbonImmutable
    {
        $value = $this->text($key);

        try {
            return $value === null ? null : CarbonImmutable::parse($value)->utc();
        } catch (Throwable) {
            return null;
        }
    }

    private function text(string $key): ?string
    {
        $value = $this->read()[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * @return array<array-key, mixed>
     */
    private function read(): array
    {
        $path = config()->string('ops_backup.drive.state_file');
        $decoded = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param  array<string, string|null>  $values
     */
    private function write(array $values): void
    {
        $path = config()->string('ops_backup.drive.state_file');
        File::ensureDirectoryExists(dirname($path), 0700);
        File::put($path, json_encode([...$this->read(), ...$values], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), true);
    }
}
