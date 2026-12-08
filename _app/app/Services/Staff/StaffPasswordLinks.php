<?php

declare(strict_types=1);

namespace App\Services\Staff;

use App\Contracts\ResetLinkSender;
use App\Enums\StaffRole;
use App\Enums\UserStatus;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Identity\EmailKey;

/**
 * The single-use link by which a staff member sets their own password (ADR 0320), so nobody else ever learns it.
 */
final readonly class StaffPasswordLinks
{
    public function __construct(private ResetLinkSender $sender, private AuditLogger $audit) {}

    /**
     * Asked for from the sign-in screen. The mailbox alone must never open a staff account, so the link goes only to a member whose
     * second factor does not live in that mailbox: an authenticator application, and no e-mail code that could be chosen instead.
     * Everybody else asks an administrator, and is told so on the screen.
     */
    public function selfService(string $email): void
    {
        $user = User::query()->where('email_key', EmailKey::of($email))->first();

        if ($user instanceof User && $this->isStaff($user) && $this->hasFactorOutsideTheMailbox($user)) {
            $this->sender->send($user);
        }
    }

    /**
     * An administrator sends the link: for a new account, or for somebody who cannot use the sign-in screen. The second factor of
     * the account is not touched.
     *
     * @return bool false when the account may not receive one now (not an active staff account, or a link went out a moment ago)
     */
    public function invite(User $member, User $actor): bool
    {
        if (! $this->isStaff($member) || ! $this->sender->send($member)) {
            return false;
        }

        $this->audit->record('security', 'staff_password_link_sent', 'Password link sent to a staff account', [], $member, $actor);

        return true;
    }

    private function isStaff(User $user): bool
    {
        return $user->status !== UserStatus::Suspended->value && $user->anonymized_at === null && $user->hasAnyRole(StaffRole::names());
    }

    private function hasFactorOutsideTheMailbox(User $user): bool
    {
        return filled($user->app_authentication_secret) && (! config()->boolean('security.mfa_email_factor') || ! (bool) $user->getAttribute('has_email_authentication'));
    }
}
