<?php

declare(strict_types=1);

namespace App\Services\Identity;

/**
 * What the person typed at the sign-in page of this request. The authentication events only carry the account's e-mail, so the audit
 * listener reads the typed identifier from here (MUS-28). Bound once per request.
 */
final class SignInContext
{
    private ?string $identifier = null;

    public function remember(string $identifier): void
    {
        $this->identifier = $identifier;
    }

    public function identifier(): ?string
    {
        return $this->identifier;
    }
}
