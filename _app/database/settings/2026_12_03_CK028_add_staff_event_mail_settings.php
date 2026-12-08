<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * CK-028: a new order, contact message, dealer application and return request always reach the panel; the e-mail copy to the
 * people who may work with that screen is a choice per event and starts switched off.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        foreach (['new_order', 'new_contact', 'new_dealer_application', 'new_return'] as $event) {
            $this->migrator->add('automations.staff_mail_'.$event.'_enabled', false);
        }
    }
};
