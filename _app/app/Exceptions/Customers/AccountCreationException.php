<?php

declare(strict_types=1);

namespace App\Exceptions\Customers;

use RuntimeException;

final class AccountCreationException extends RuntimeException
{
    private function __construct(string $message, public readonly string $reason)
    {
        parent::__construct($message);
    }

    public static function alreadyMember(): self
    {
        return new self('An account with this address already exists.', 'already_member');
    }

    public static function notAGuestOrder(): self
    {
        return new self('The order already belongs to an account.', 'not_a_guest_order');
    }
}
