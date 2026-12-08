<?php

declare(strict_types=1);

namespace App\Exceptions\Legal;

use App\Exceptions\Concerns\HasUserMessage;
use RuntimeException;

final class LegalVersionException extends RuntimeException
{
    use HasUserMessage;

    private const string FAILURE_GROUP = 'legal_version';

    public static function wrongState(string $action, string $status): self
    {
        return self::because('wrong_state', "Cannot {$action} a version that is {$status}.");
    }

    public static function hashMismatch(): self
    {
        return self::because('hash_mismatch', 'The text changed after approval; it needs a new approval.');
    }

    public static function notApproved(): self
    {
        return self::because('not_approved', 'A legal text cannot be published without a lawyer approval.');
    }

    public static function consentTextWithoutSender(): self
    {
        return self::because('consent_text_without_sender', 'The marketing permission text must name the sender with {seller.title}.');
    }

    public static function pastEffectiveDate(): self
    {
        return self::because('past_effective_date', 'A legal text cannot start in the past.');
    }

    public static function selfApproval(): self
    {
        return self::because('self_approval', 'The person who edited a legal text cannot record its approval.');
    }

    /**
     * @param  list<string>  $placeholders
     */
    public static function unknownPlaceholders(array $placeholders): self
    {
        return self::because('unknown_placeholders', 'Unknown placeholders: '.implode(', ', $placeholders), ['placeholders' => implode(', ', $placeholders)]);
    }
}
