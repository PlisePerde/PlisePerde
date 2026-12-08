<?php

declare(strict_types=1);

namespace App\Exceptions\Reviews;

use App\Exceptions\Concerns\HasUserMessage;
use RuntimeException;

/**
 * A review that breaks a rule of docs/03-domain/reviews-qa.md; the message names the rule.
 */
final class ReviewException extends RuntimeException
{
    use HasUserMessage;

    private const string FAILURE_GROUP = 'review';

    public static function notDelivered(): self
    {
        return self::because('not_delivered', 'YRM-02: only a delivered order line can be reviewed.');
    }

    public static function notYourLine(): self
    {
        return self::because('not_your_line', 'YRM-01: a review belongs to a line of the buyer\'s own order.');
    }

    public static function alreadyReviewed(): self
    {
        return self::because('already_reviewed', 'YRM-03: this order line already has a review.');
    }

    public static function invalidRating(): self
    {
        return self::because('invalid_rating', 'YRM-07: the rating is a whole number from 1 to 5.');
    }

    public static function badLength(string $field): self
    {
        return self::because('bad_length', "YRM-08: the {$field} length is outside the allowed range.");
    }

    public static function notAllowed(string $from, string $to): self
    {
        return self::because('not_allowed', "A review cannot move from {$from} to {$to}.");
    }

    public static function reasonRequired(): self
    {
        return self::because('reason_required', 'YRM-16: a rejection needs one of the listed reasons.');
    }

    public static function hideReasonRequired(): self
    {
        return self::because('hide_reason_required', 'YRM-20: hiding a published review needs a reason.');
    }

    public static function replyNotAllowed(): self
    {
        return self::because('reply_not_allowed', 'YRM-18: only an approved review can get a public reply.');
    }
}
