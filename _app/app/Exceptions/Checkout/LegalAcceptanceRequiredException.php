<?php

declare(strict_types=1);

namespace App\Exceptions\Checkout;

use App\Exceptions\Concerns\HasUserMessage;
use RuntimeException;

final class LegalAcceptanceRequiredException extends RuntimeException
{
    use HasUserMessage;

    private const string FAILURE_GROUP = 'legal_acceptance';

    /**
     * @param  list<string>  $codes
     */
    public static function for(array $codes): self
    {
        return self::because('required', 'These documents must be accepted: '.implode(', ', $codes), ['documents' => implode(', ', $codes)]);
    }

    /**
     * The texts filled from the order differ from the ones the customer read: they must be shown and accepted again (MSF-02).
     */
    public static function textChanged(): self
    {
        return self::because('text_changed', 'The filled legal texts differ from the ones that were shown.');
    }
}
