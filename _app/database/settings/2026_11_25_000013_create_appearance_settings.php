<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('appearance.announcement_enabled', true);
        $this->migrator->add('appearance.announcement_text', []);
        $this->migrator->add('appearance.products_per_page', 12);
        $this->migrator->add('appearance.product_card_options');
        $this->migrator->add('appearance.show_low_stock_badge');
        $this->migrator->add('appearance.best_seller_period_days');
        $this->migrator->add('appearance.back_in_stock_visibility');
        $this->migrator->add('appearance.install_prompt_dismiss_days', 7);
    }
};
