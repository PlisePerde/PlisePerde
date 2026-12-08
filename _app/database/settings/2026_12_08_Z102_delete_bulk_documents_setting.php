<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The bulk document centre is gone (CK-013), so its item limit has no reader left.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->delete('documents.bulk_max_items');
    }

    /** Brings the (unset) limit back so the earlier migration rolls back on a development database. */
    public function down(): void
    {
        $this->migrator->add('documents.bulk_max_items');
    }
};
