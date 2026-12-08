<?php

declare(strict_types=1);

namespace App\Exceptions\Dealers;

use App\Exceptions\Concerns\HasUserMessage;
use RuntimeException;

/**
 * Why a dealer-application decision was refused; the message staff read comes from `failures.dealer_application.{reason}`.
 */
final class DealerApplicationException extends RuntimeException
{
    use HasUserMessage;

    private const string FAILURE_GROUP = 'dealer_application';

    public static function alreadyDecided(): self
    {
        return self::because('already_decided', 'The application was decided already.');
    }

    public static function noDealerGroup(): self
    {
        return self::because('no_dealer_group', 'There is no active dealer group to put the applicant in.');
    }

    public static function emailConflict(): self
    {
        return self::because('email_conflict', 'The e-mail address collides with another account (S5-105).');
    }
}
