<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The key a webhook sender signed with before a rotation; it is accepted next to the current one until it is cleared (ARC-01-0339/0343).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->addEncrypted('messaging.email_webhook_secret_previous');
        $this->migrator->addEncrypted('messaging.whatsapp_app_secret_previous');
    }
};
