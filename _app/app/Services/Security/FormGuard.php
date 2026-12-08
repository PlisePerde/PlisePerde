<?php

declare(strict_types=1);

namespace App\Services\Security;

use App\Settings\SecuritySettings;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * The minimum-fill-time half of SEC-14. Every public form carries an encrypted stamp that names the form and the moment it was
 * rendered; a submission without a readable stamp of that very form, or sooner than `security.honeypot_min_seconds` after it,
 * counts as automated. While the setting is empty the time check is off and only the hidden trap field applies.
 */
final class FormGuard
{
    private const string SEPARATOR = '|';

    public function stamp(string $form): string
    {
        return Crypt::encryptString($form.self::SEPARATOR.now()->getTimestamp());
    }

    public function isTooFast(string $stamp, string $form): bool
    {
        $minimum = $this->minimumSeconds();

        if ($minimum === null) {
            return false;
        }

        $issuedAt = $this->issuedAt($stamp, $form);

        return $issuedAt === null || now()->getTimestamp() - $issuedAt < $minimum;
    }

    private function minimumSeconds(): ?int
    {
        return rescue(static fn (): ?int => app(SecuritySettings::class)->honeypot_min_seconds, null, false);
    }

    private function issuedAt(string $stamp, string $form): ?int
    {
        try {
            $parts = explode(self::SEPARATOR, Crypt::decryptString($stamp), 2);
        } catch (DecryptException) {
            return null;
        }

        return count($parts) === 2 && $parts[0] === $form ? (int) $parts[1] : null;
    }
}
