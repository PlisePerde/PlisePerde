<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Adds the stock-alert sign-up limiter to the stored `security.rate_limits` (OTM-21: one address cannot be flooded with confirmations).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('security.rate_limits', static function (mixed $limits): array {
            $limits = json_decode((string) json_encode($limits), true, 512, JSON_THROW_ON_ERROR);
            $limits['stock_alert'] ??= ['max' => 5, 'decay_seconds' => 3600];

            return $limits;
        });
    }
};
