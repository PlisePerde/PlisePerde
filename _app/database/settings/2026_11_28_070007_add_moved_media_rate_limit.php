<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Adds the limiter of the former picture addresses to the stored `security.rate_limits`, so no route carries a written limit (SEC-17).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('security.rate_limits', static function (mixed $limits): array {
            $limits = json_decode((string) json_encode($limits), true, 512, JSON_THROW_ON_ERROR);
            $limits['moved_media'] ??= ['max' => 120, 'decay_seconds' => 60];

            return $limits;
        });
    }
};
