<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('backup.database_schedule', '0 * * * *');
        $this->migrator->add('backup.full_schedule');
        $this->migrator->add('backup.files_schedule');
        $this->migrator->add('backup.retention', [
            'daily' => 7,
            'weekly' => 4,
            'monthly' => 6,
        ]);
        $this->migrator->add('backup.destinations', ['local']);
        $this->migrator->addEncrypted('backup.destination_credentials', []);
        $this->migrator->addEncrypted('backup.archive_password');
        $this->migrator->add('backup.health_max_age_hours');
        $this->migrator->add('backup.notification_email');
    }
};
