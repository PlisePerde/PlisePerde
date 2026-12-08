<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('documents.internal_locale', 'tr');
        $this->migrator->add('documents.qr_link_ttl_days');
        $this->migrator->add('documents.bulk_max_items');
    }
};
