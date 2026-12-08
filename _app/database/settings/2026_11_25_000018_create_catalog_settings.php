<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('catalog.price_history_days', 30);
        $this->migrator->add('catalog.dimension_input_decimals', 1);
        $this->migrator->add('catalog.wizard_price_debounce_ms', 300);
    }
};
