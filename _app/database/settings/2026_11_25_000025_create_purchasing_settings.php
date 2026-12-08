<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('purchasing.po_number_format', 'PO-{YYYY}-{SEQ4}');
        $this->migrator->add('purchasing.over_receipt_tolerance_basis_points', 500);
        $this->migrator->add('purchasing.suggestion_run_time', '06:00');
        $this->migrator->add('purchasing.consumption_window_days', 30);
        $this->migrator->add('purchasing.reorder_multiplier', 2);
    }
};
