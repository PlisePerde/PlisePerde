<?php

declare(strict_types=1);

namespace App\Services\Operations\Health\Probes;

use App\Contracts\HealthProbe;
use App\Services\Operations\Health\HealthFinding;
use App\Services\Settings\SettingsKeyHealth;

/**
 * Encrypted settings no application key opens (APP_KEY changed, SET-05): the integrations behind them are silently off.
 */
final readonly class SettingsKeysProbe implements HealthProbe
{
    public function __construct(private SettingsKeyHealth $settingsKeys) {}

    public function needsDatabase(): bool
    {
        return true;
    }

    public function findings(): array
    {
        $count = count($this->settingsKeys->undecryptable());

        return $count === 0 ? [] : [new HealthFinding(HealthFinding::P1, 'settings_keys', $count.' encrypted setting(s) cannot be decrypted; see settings:reencrypt.')];
    }
}
