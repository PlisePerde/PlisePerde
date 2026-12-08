<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The address and the carrier a customer sends the return parcel to (TD-188); empty means the business address, no carrier name.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('returns.return_address');
        $this->migrator->add('returns.return_carrier');
    }

    public function down(): void
    {
        $this->migrator->delete('returns.return_address');
        $this->migrator->delete('returns.return_carrier');
    }
};
