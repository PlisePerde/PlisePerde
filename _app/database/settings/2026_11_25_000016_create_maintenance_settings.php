<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('maintenance.enabled', false);
        $this->migrator->add('maintenance.message', []);
        $this->migrator->add('maintenance.expected_return_at');
        $this->migrator->add('maintenance.allowed_ips', []);
        $this->migrator->addEncrypted('maintenance.bypass_secret');
    }
};
