<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The official legal guarantee notice, one library picture per language (H-02). Empty: nothing is shown.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('legal.guarantee_notice_media_ids', []);
    }

    public function down(): void
    {
        $this->migrator->delete('legal.guarantee_notice_media_ids');
    }
};
