<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Contracts\ResetLinkSender;
use App\Enums\StaffRole;
use App\Models\User;

/**
 * Sends a customer's single-use reset link to the account's e-mail address (MUS-65, MUS-91). Asked for by identifier at the public
 * page and by staff for one customer; nobody ever sees or sets a customer's password.
 */
final readonly class PasswordResetLinks
{
    public function __construct(private LoginIdentifierDetector $identifiers, private ResetLinkSender $sender) {}

    /**
     * The customer account an identifier opens, or null: an unknown value, a suspended or anonymised account, an unproved phone number,
     * a dealer code outside the dealer group and a staff account all answer the same way.
     */
    public function accountOf(string $identifier, ?string $phoneCountry = null): ?User
    {
        $user = $this->identifiers->find($identifier, $phoneCountry);

        return $user instanceof User && ! $user->hasAnyRole(StaffRole::names()) ? $user : null;
    }

    /**
     * @return bool whether the broker accepted the request (it refuses a second link within its own cool-down)
     */
    public function send(User $user): bool
    {
        return $this->sender->send($user);
    }
}
