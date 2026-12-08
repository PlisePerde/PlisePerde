<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Enums\SecurityChange;
use App\Models\User;
use App\Services\Audit\AuditLogger;

/**
 * What follows an edit of a staff account in the panel (ADM-14, ROL-09, MUS-69): an audit entry with the old and new values,
 * a warning to the former and the new address, and a new address that counts as unverified.
 */
final readonly class StaffAccountChanges
{
    public function __construct(private AuditLogger $audit, private SecurityNotices $notices) {}

    /**
     * @return array{name: string, email: string, password: string, roles: list<string>}
     */
    public function snapshot(User $user): array
    {
        return [
            'name' => (string) $user->name,
            'email' => (string) $user->email,
            'password' => (string) $user->getAuthPassword(),
            'roles' => array_values(array_map(strval(...), $user->unsetRelation('roles')->getRoleNames()->sort()->all())),
        ];
    }

    /**
     * @param  array{name: string, email: string, password: string, roles: list<string>}  $before
     */
    public function record(User $user, array $before, string $accountUrl): void
    {
        $after = $this->snapshot($user);
        $changed = array_keys(array_filter($after, static fn (mixed $value, string $key): bool => $value !== $before[$key], ARRAY_FILTER_USE_BOTH));

        if ($changed === []) {
            return;
        }

        $emailChanged = in_array('email', $changed, true);

        if ($emailChanged) {
            $user->forceFill(['email_verified_at' => null])->save();
        }

        $only = array_flip($changed);
        // The password key is redacted by the logger: the entry says it changed and never carries a hash.
        $this->audit->record('security', 'staff_account_changed', 'Staff account changed', ['old' => array_intersect_key($before, $only), 'new' => array_intersect_key($after, $only)], $user);

        if ($emailChanged) {
            $this->notices->send($user, SecurityChange::Email, $before['email'], $accountUrl);
        }

        if (in_array('password', $changed, true)) {
            $this->notices->send($user, SecurityChange::Password, $emailChanged ? $before['email'] : null, $accountUrl);
        }
    }
}
