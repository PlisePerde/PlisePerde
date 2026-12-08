<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('checkout.guest_checkout_enabled', true);
        $this->migrator->add('checkout.order_note_max_length', 500);
    }
};
