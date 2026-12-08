<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The shop has no brand pages (CK-022), so a saved switch for them has no reader left.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('appearance.back_in_stock_visibility', static function (?array $areas): ?array {
            if ($areas === null) {
                return null;
            }

            unset($areas['brand']);

            return $areas === [] ? null : $areas;
        });
    }
};
