<?php

declare(strict_types=1);

namespace App\Services\Customers;

use App\Models\User;

/**
 * The contact details a signed-in customer has already given (MUS-17): first and last name, e-mail and phone, read from the account
 * so a form never asks again for what the shop knows. Accounts created with only a full name are split at the last space.
 */
final readonly class MemberContact
{
    /**
     * @return array{first_name: string, last_name: string, email: string, phone: string}
     */
    public function of(User $user): array
    {
        $first = trim((string) $user->first_name);
        $last = trim((string) $user->last_name);

        if ($first === '' && $last === '') {
            [$first, $last] = $this->split(trim((string) $user->name));
        }

        return ['first_name' => $first, 'last_name' => $last, 'email' => trim((string) $user->email), 'phone' => trim((string) $user->phone)];
    }

    /**
     * @return array{string, string}
     */
    private function split(string $fullName): array
    {
        $position = mb_strrpos($fullName, ' ');

        return $position === false ? [$fullName, ''] : [mb_substr($fullName, 0, $position), mb_substr($fullName, $position + 1)];
    }
}
