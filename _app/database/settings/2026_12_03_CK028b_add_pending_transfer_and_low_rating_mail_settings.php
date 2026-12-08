<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * CK-028: a bank transfer the customer declared as paid is a new staff event with an optional e-mail copy (off at first), and the
 * existing low-rating e-mail gets its switch (on at first, since it was always sent).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('automations.staff_mail_pending_transfer_enabled', false);
        $this->migrator->add('automations.staff_mail_low_rating_enabled', true);
    }

    public function down(): void
    {
        $this->migrator->delete('automations.staff_mail_pending_transfer_enabled');
        $this->migrator->delete('automations.staff_mail_low_rating_enabled');
    }
};
