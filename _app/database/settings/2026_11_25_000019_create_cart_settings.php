<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('cart.guest_ttl_days', 30);
        $this->migrator->add('cart.member_ttl_days', 90);
    }
};
