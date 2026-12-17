<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The shop visits Yalova as well as Bolu (user decision 18.12.2026, ADR-0832): Yalova (77) joins the service provinces; a
 * province already listed stays, and a shop that has none set is left as it is.
 */
return new class extends SettingsMigration
{
    private const int YALOVA = 77;

    public function up(): void
    {
        $this->migrator->update('services.service_provinces', static function (mixed $provinces): mixed {
            if (! is_array($provinces) || in_array(self::YALOVA, $provinces, true)) {
                return $provinces;
            }

            return [...$provinces, self::YALOVA];
        });
    }

    public function down(): void {}
};
