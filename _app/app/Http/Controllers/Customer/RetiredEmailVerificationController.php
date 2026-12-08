<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

/**
 * Filament registers `verify/{id}/{hash}` whenever a panel verifies e-mail addresses, and offers no way to leave it out or to
 * name the user by anything but the internal id. The shop never links to it (VerifyEmailLinkController carries the public id),
 * so this class takes the place of Filament's controller in the container and the address answers like one that does not exist
 * (AGENTS.md rule 4, PM-03).
 */
final readonly class RetiredEmailVerificationController
{
    public function __invoke(): never
    {
        abort(404);
    }
}
