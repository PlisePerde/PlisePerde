<?php

declare(strict_types=1);

namespace App\Data\Identity;

use App\Enums\LoginIdentifierType;

/**
 * What a customer typed into the single login field, reduced to its canonical key.
 */
final readonly class LoginIdentifier
{
    public function __construct(public LoginIdentifierType $type, public string|int $key) {}
}
