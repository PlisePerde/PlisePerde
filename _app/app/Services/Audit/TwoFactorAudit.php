<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Models\User;

/**
 * Records every change of an account's second factor (SEC-70), wherever it comes from: either panel's own two-factor screen,
 * a recovery code being used up or the console recovery command. Only what changed is written, never a secret.
 */
final readonly class TwoFactorAudit
{
    public function __construct(private AuditLogger $audit) {}

    public function record(User $user): void
    {
        $changes = [];

        if ($user->wasChanged('app_authentication_secret')) {
            $changes['authenticator_app'] = $user->getAttributes()['app_authentication_secret'] === null ? 'disabled' : 'enabled';
        }

        if ($user->wasChanged('app_authentication_recovery_codes')) {
            $changes['recovery_codes'] = AuditLogger::CHANGED;
        }

        if ($user->wasChanged('has_email_authentication')) {
            $changes['email_code'] = (bool) $user->getAttribute('has_email_authentication') ? 'enabled' : 'disabled';
        }

        if ($changes !== []) {
            // The key names avoid the words the logger redacts, so the audit shows what changed.
            $this->audit->record('security', 'mfa_changed', 'Two-factor settings changed', ['factors' => $changes], $user);
        }
    }
}
