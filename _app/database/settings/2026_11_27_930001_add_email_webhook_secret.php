<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The shared secret the mail service signs its bounce and complaint notifications with (BLD-33, T-2.12.08).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->addEncrypted('messaging.email_webhook_secret');
    }
};
