<?php

declare(strict_types=1);

namespace App\Services\Staff;

use App\Enums\UserStatus;
use App\Exceptions\LastSuperAdminException;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Closing and reopening a staff account. The row stays because orders, notes and the audit trail point to it (SCR-12); a suspended
 * account cannot sign in and its open sessions end at once.
 */
final readonly class StaffAccountStatus
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @throws LastSuperAdminException
     */
    public function suspend(User $target, User $actor): void
    {
        DB::transaction(function () use ($target): void {
            $user = $this->locked($target);

            if ($user->isLastSuperAdmin()) {
                throw LastSuperAdminException::create();
            }

            $this->write($user, UserStatus::Suspended);
            $user->setRememberToken(Str::random(60));
            $user->saveQuietly();
            DB::table('sessions')->where('user_id', $user->getKey())->delete();
        });

        $target->refresh();
        $this->audit->record('authorization', 'user_suspended', 'authorization.user_suspended', ['actor' => $actor->public_id], $target);
    }

    public function reactivate(User $target, User $actor): void
    {
        DB::transaction(function () use ($target): void {
            $this->write($this->locked($target), UserStatus::Active);
        });

        $target->refresh();
        $this->audit->record('authorization', 'user_reactivated', 'authorization.user_reactivated', ['actor' => $actor->public_id], $target);
    }

    /**
     * Removes the second factor and ends open sessions, so the next sign-in enrols a new device; audited.
     */
    public function resetMfa(User $target, User $actor): void
    {
        DB::transaction(function () use ($target): void {
            $user = $this->locked($target);
            $user->forceFill(['app_authentication_secret' => null, 'app_authentication_recovery_codes' => null, 'has_email_authentication' => false])->save();
            DB::table('sessions')->where('user_id', $user->getKey())->delete();
        });

        $target->refresh();
        $this->audit->record('security', 'mfa_reset_from_panel', 'security.mfa_reset_from_panel', ['actor' => $actor->public_id], $target);
    }

    private function locked(User $target): User
    {
        return User::query()->whereKey($target->getKey())->lockForUpdate()->firstOrFail();
    }

    private function write(User $user, UserStatus $status): void
    {
        if ($user->status === UserStatus::Anonymized->value) {
            return;
        }

        $user->forceFill(['status' => $status->value])->save();
    }
}
