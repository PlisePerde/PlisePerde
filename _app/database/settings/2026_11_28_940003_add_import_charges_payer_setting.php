<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Who pays customs duties and import taxes of a delivery abroad. The default tells the buyer before the order that such charges
 * may apply and are not in the total; an extra charge nobody was told about could not be asked from a consumer (owner decides).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('legal.import_charges_payer', 'customer');
    }
};
