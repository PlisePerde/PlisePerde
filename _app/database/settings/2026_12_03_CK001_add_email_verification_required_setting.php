<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * CK-001: whether a new member must confirm the e-mail address before using the account. Off by default: registration is quick,
 * no verification message is sent and the member panel opens right after signing in (CK-004).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('security.email_verification_required', false);
    }

    public function down(): void
    {
        $this->migrator->delete('security.email_verification_required');
    }
};
