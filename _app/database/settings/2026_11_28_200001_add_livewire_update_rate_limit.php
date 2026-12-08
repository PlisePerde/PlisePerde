<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Adds the ceiling of the shared Livewire update endpoint (`livewire_update`, P7-011) to the stored `security.rate_limits`.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('security.rate_limits', static function (mixed $limits): array {
            $limits = json_decode((string) json_encode($limits), true, 512, JSON_THROW_ON_ERROR);
            $limits['livewire_update'] ??= ['max' => 600, 'decay_seconds' => 60];

            return $limits;
        });
    }
};
