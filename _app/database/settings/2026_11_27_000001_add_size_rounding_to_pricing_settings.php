<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('pricing.size_step_mm', 100);
        $this->migrator->add('pricing.flat_price_area_mm2', 1_000_000);
    }
};
