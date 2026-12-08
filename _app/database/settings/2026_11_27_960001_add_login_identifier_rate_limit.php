<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Adds the per-identifier sign-in ceiling (`login_identifier`, S3-01-003) to the stored `security.rate_limits`: many machines cannot guess one member's code, while a stranger on one address cannot lock the member out.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('security.rate_limits', static function (mixed $limits): array {
            $limits = json_decode((string) json_encode($limits), true, 512, JSON_THROW_ON_ERROR);
            $limits['login_identifier'] ??= ['max' => 30, 'decay_seconds' => 900];

            return $limits;
        });
    }
};
