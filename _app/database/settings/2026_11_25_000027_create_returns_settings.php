<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('returns.withdrawal_days');
        $this->migrator->add('returns.defect_report_days');
        $this->migrator->add('returns.shipment_wait_days');
        $this->migrator->add('returns.min_description_chars', 20);
        $this->migrator->add('returns.max_photos', 6);
        $this->migrator->add('returns.max_video_kilobytes');
    }
};
