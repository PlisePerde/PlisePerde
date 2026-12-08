<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Adds the limiter of the anonymous read-only catalogue API (`public_api`, spec 060 API-04) to the stored `security.rate_limits`.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('security.rate_limits', static function (mixed $limits): array {
            $limits = json_decode((string) json_encode($limits), true, 512, JSON_THROW_ON_ERROR);
            $limits['public_api'] ??= ['max' => 60, 'decay_seconds' => 60];

            return $limits;
        });
    }
};
