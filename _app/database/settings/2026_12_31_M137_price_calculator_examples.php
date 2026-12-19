<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The price calculator page's worked examples (spec 104, ADR-0841): the windows its "Example Calculations" table prices step by step,
 * "width x height" in centimetres, in the order shown. The defaults are a small bathroom window inside the flat area, a kitchen
 * casement that rounds up, a living-room window and a glass balcony panel.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('pricing.calculator_examples', ['45x120', '87x143', '140x200', '70x180']);
    }

    public function down(): void
    {
        $this->migrator->delete('pricing.calculator_examples');
    }
};
