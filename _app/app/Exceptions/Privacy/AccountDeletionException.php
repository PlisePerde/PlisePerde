<?php

declare(strict_types=1);

namespace App\Exceptions\Privacy;

use RuntimeException;

final class AccountDeletionException extends RuntimeException
{
    private function __construct(string $message, public readonly string $reason)
    {
        parent::__construct($message);
    }

    public static function openWork(): self
    {
        return new self('An open order, return or service request must be closed first.', 'open_work');
    }

    public static function alreadyAnonymized(): self
    {
        return new self('The account is already anonymized.', 'already_anonymized');
    }
}
