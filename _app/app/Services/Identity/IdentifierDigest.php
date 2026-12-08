<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Data\Identity\LoginIdentifier;
use App\Services\Localization\TurkishText;

/**
 * The keyed hash of a typed sign-in identifier in its normalized form (E.164 number, e-mail key, dealer number). Limiter keys and the
 * audit log hold this value, never the identifier itself (MUS-27…MUS-29). Text that is no identifier is hashed lower-cased as typed.
 */
final readonly class IdentifierDigest
{
    public function __construct(private LoginIdentifierDetector $detector, private TurkishText $text) {}

    public function of(string $identifier): string
    {
        $detected = $this->detector->detect($identifier);

        return $this->hash($detected instanceof LoginIdentifier
            ? $detected->type->value.':'.$this->canonical($detected)
            : 'text:'.$this->text->lower(trim($identifier), 'en'));
    }

    /**
     * What kind of identifier was typed, or null when it is none.
     */
    public function typeOf(string $identifier): ?string
    {
        return $this->detector->detect($identifier)?->type->value;
    }

    private function canonical(LoginIdentifier $identifier): string
    {
        return $this->text->lower((string) $identifier->key, 'en');
    }

    private function hash(string $value): string
    {
        return hash_hmac('sha256', $value, config()->string('app.key'));
    }
}
