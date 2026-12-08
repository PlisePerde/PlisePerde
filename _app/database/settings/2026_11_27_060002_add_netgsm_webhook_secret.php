<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The shared secret Netgsm sends back in a header with every delivery report (BLD-50); written by `sms:register-webhook`.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->addEncrypted('messaging.netgsm_webhook_secret');
    }
};
