<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/*
 * Spec 092: notifications of the store app. The Apple team, key and app identifiers are not secret; the key file is.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('messaging.push_enabled', true);
        $this->migrator->add('messaging.apns_team_id', 'PVSU57J8B5');
        $this->migrator->add('messaging.apns_key_id', '68Z95678X7');
        $this->migrator->add('messaging.apns_bundle_id', 'com.pliseperde.app');
        $this->migrator->addEncrypted('messaging.apns_private_key');
    }
};
