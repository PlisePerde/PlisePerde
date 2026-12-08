<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('production.daily_cutoff_time');
        $this->migrator->add('production.packing_days');
        $this->migrator->add('production.align_to_requested_date', false);
        $this->migrator->add('production.qc_photo_required', false);
    }
};
