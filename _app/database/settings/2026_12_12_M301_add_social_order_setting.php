<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The order of the social icons (spec 068, ADR-0749): the profile map cannot keep one, because the database may reorder the
 * keys of stored JSON.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('integrations.social_order', ['facebook', 'instagram', 'pinterest', 'linkedin', 'youtube', 'whatsapp', 'tiktok', 'x']);
    }

    public function down(): void
    {
        $this->migrator->delete('integrations.social_order');
    }
};
