<?php

declare(strict_types=1);

namespace App\Services\Customers;

use App\Enums\UserStatus;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Identity\SessionRevoker;

/**
 * Staff suspend and reactivate a customer account (MUS-90). A suspended account cannot sign in and every open session ends at once;
 * its orders, addresses and permissions are kept. An anonymised account never changes again.
 */
final readonly class AccountStatus
{
    public function __construct(private SessionRevoker $sessions, private AuditLogger $audit) {}

    public function suspend(User $user, User $actor): bool
    {
        if (! $this->move($user, UserStatus::Active, UserStatus::Suspended, 'account_suspended', $actor)) {
            return false;
        }

        $this->sessions->revokeAll($user);

        return true;
    }

    public function reactivate(User $user, User $actor): bool
    {
        return $this->move($user, UserStatus::Suspended, UserStatus::Active, 'account_reactivated', $actor);
    }

    private function move(User $user, UserStatus $from, UserStatus $to, string $event, User $actor): bool
    {
        // One conditional update, so an erasure running at the same moment can never be undone by a status change; the maintenance account is never moved (CK-029).
        $changed = User::query()->whereKey($user->id)->where('is_protected', false)->where('status', $from->value)->update(['status' => $to->value]);

        if ($changed !== 1) {
            return false;
        }

        $user->status = $to->value;
        $this->audit->record('customer', $event, $event, ['customer' => $user->public_id], $user, $actor);

        return true;
    }
}
