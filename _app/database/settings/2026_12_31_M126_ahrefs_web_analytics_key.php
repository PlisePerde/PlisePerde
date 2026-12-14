<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The site key of Ahrefs Web Analytics (owner's decision 14.12.2026): a cookieless visitor count; empty keeps the script off.
 * Stored in plain text like the other public measurement ids, which the page prints anyway.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('integrations.ahrefs_analytics_key', 'YJALUakKB5hd4qYKiJLdzg');
    }

    public function down(): void
    {
        $this->migrator->delete('integrations.ahrefs_analytics_key');
    }
};
