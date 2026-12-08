<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\SecurityChange;
use App\Models\User;
use App\Services\Identity\SecurityNotices;
use App\Services\Identity\SessionRevoker;
use Illuminate\Auth\Events\PasswordReset;

/**
 * A reset password closes every open session of the account (MUS-66) and warns the owner (MUS-69).
 */
final readonly class SecureAccountAfterPasswordReset
{
    public function __construct(private SessionRevoker $sessions, private SecurityNotices $notices) {}

    public function handle(PasswordReset $event): void
    {
        $user = $event->user;

        if (! $user instanceof User) {
            return;
        }

        $this->sessions->revokeAll($user);
        $this->notices->send($user, SecurityChange::Password);
    }
}
