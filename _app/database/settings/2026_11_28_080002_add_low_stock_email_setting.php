<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * OTM-63: the low stock alert always reaches the panel; the e-mail copy is a choice and starts switched off.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('automations.low_stock_mail_enabled', false);
    }
};
