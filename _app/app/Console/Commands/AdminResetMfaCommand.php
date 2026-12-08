<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('admin:reset-mfa {email : E-mail address of the staff account}')]
#[Description('Remove the two-factor setup of one account so the user can enrol a new device (console recovery, incident runbook INC)')]
final class AdminResetMfaCommand extends Command
{
    public function handle(AuditLogger $audit): int
    {
        $user = User::query()->where('email', (string) $this->argument('email'))->first();

        if (! $user instanceof User) {
            $this->components->error('No account with this e-mail address.');

            return self::FAILURE;
        }

        $user->forceFill(['app_authentication_secret' => null, 'app_authentication_recovery_codes' => null, 'has_email_authentication' => false])->save();
        $audit->record('security', 'mfa_reset_from_console', 'Two-factor setup removed from the console', [], $user);
        $this->components->info('Two-factor setup removed; the user enrols a new device at the next sign-in.');

        return self::SUCCESS;
    }
}
