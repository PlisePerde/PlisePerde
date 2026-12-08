<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('retention.privacy_request_response_days');
        $this->migrator->add('retention.purge_schedule', '0 3 1 * *');
    }
};
