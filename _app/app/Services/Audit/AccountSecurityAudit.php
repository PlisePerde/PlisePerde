<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Enums\StaffRole;
use App\Models\User;

/**
 * Records a changed sign-in address or password of a staff account, whichever screen or command changed it (DK-02). The
 * address is written masked and the password never.
 */
final readonly class AccountSecurityAudit
{
    private const int SHOWN_LETTERS = 2;

    public function __construct(private AuditLogger $audit) {}

    public function record(User $user): void
    {
        $changes = [];

        if ($user->wasChanged('email')) {
            $changes['address'] = ['from' => $this->masked((string) ($user->getPrevious()['email'] ?? '')), 'to' => $this->masked((string) $user->email)];
        }

        if ($user->wasChanged('password')) {
            $changes['sign_in_secret'] = AuditLogger::CHANGED;
        }

        if ($changes !== [] && $user->roles()->whereIn('name', StaffRole::names())->exists()) {
            $this->audit->record('security', 'staff_sign_in_changed', 'Staff sign-in details changed', $changes, $user);
        }
    }

    private function masked(string $address): string
    {
        [$name, $domain] = array_pad(explode('@', $address, 2), 2, '');

        return mb_substr($name, 0, self::SHOWN_LETTERS).'…@'.$domain;
    }
}
