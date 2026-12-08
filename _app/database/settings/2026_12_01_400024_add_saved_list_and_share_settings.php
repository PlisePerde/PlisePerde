<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The list of kept configurations in the visitor's browser (W-11, S-09) and sharing the cart (S-09).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('cart.saved_list_enabled', true);
        $this->migrator->add('cart.share_enabled', true);
    }

    public function down(): void
    {
        $this->migrator->delete('cart.saved_list_enabled');
        $this->migrator->delete('cart.share_enabled');
    }
};
