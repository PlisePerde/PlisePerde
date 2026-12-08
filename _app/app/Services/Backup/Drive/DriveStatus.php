<?php

declare(strict_types=1);

namespace App\Services\Backup\Drive;

use App\Settings\BackupSettings;
use Carbon\CarbonImmutable;

/**
 * What the admin page and the health check show about the Drive copy; read from settings and `DriveState` only.
 */
final readonly class DriveStatus
{
    public const string DISABLED = 'disabled';

    public const string NOT_CONFIGURED = 'not_configured';

    public const string FAILED = 'failed';

    public const string READY = 'ready';

    public function __construct(
        public string $state,
        public int $intervalDays,
        public ?CarbonImmutable $lastSuccessAt,
        public ?string $lastFile,
        public ?CarbonImmutable $lastAttemptAt,
        public ?string $lastError,
    ) {}

    public static function read(BackupSettings $settings, DriveState $state): self
    {
        $code = match (true) {
            ! $settings->drive_enabled => self::DISABLED,
            ! DriveCredentials::isConfigured($settings) => self::NOT_CONFIGURED,
            $state->lastError() !== null => self::FAILED,
            default => self::READY,
        };

        return new self($code, max(1, $settings->drive_interval_days), $state->lastSuccessAt(), $state->lastFile(), $state->lastAttemptAt(), $state->lastError());
    }

    public function enabled(): bool
    {
        return $this->state !== self::DISABLED;
    }

    /**
     * When the next upload is due; null when it is due now (never sent, or the interval has passed).
     */
    public function nextDueAt(CarbonImmutable $now): ?CarbonImmutable
    {
        $next = $this->lastSuccessAt?->addDays($this->intervalDays);

        return $next instanceof CarbonImmutable && $next->greaterThan($now) ? $next : null;
    }
}
