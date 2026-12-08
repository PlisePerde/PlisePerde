<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * FYT-38: the optional price-ending rule after currency conversion (`to_90`, `to_whole`) was never read by any code path and is out of the
 * first release (ADR-0015 only asks for margin and arithmetic rounding, FYT-07). The key is removed instead of being left as a switch that does nothing.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->deleteIfExists('regions.fx_rounding_rule');
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('regions.fx_rounding_rule');
        $this->migrator->add('regions.fx_rounding_rule', 'none');
    }
};
