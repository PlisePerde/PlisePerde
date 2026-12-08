<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The contact form and the call-back request (K-12). Off until the shop's privacy notice covers them.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('contact.form_enabled', false);
        $this->migrator->add('contact.callback_enabled', false);
        $this->migrator->add('contact.form_topics', []);
    }

    public function down(): void
    {
        $this->migrator->delete('contact.form_enabled');
        $this->migrator->delete('contact.callback_enabled');
        $this->migrator->delete('contact.form_topics');
    }
};
