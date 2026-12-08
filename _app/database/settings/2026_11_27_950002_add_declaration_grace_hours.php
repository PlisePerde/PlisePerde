<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * ODM-34: how long a bank transfer the customer only declared ("I paid", no receipt) keeps its stock reserved.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('payments.declaration_grace_hours', 48);
    }
};
