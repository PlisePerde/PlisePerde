<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Two more ways to reach the shop for the contact column of the footer: the live support chat and the Telegram address. Both start
 * empty; a link shows only while its address is filled in the settings.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('contact.live_chat_url', null);
        $this->migrator->add('contact.telegram_url', null);
    }

    public function down(): void
    {
        $this->migrator->delete('contact.live_chat_url');
        $this->migrator->delete('contact.telegram_url');
    }
};
