<?php

declare(strict_types=1);

namespace App\Exceptions\Service;

use App\Exceptions\Concerns\HasUserMessage;
use RuntimeException;

/**
 * A service request that breaks a rule of docs/03-domain/returns-warranty.md; the message names the rule.
 */
final class ServiceRequestException extends RuntimeException
{
    use HasUserMessage;

    private const string FAILURE_GROUP = 'service';

    public static function notPurchased(): self
    {
        return self::because('not_purchased', 'IAD-70: a service request needs a line of an order bought on the site.');
    }

    public static function notYourOrder(): self
    {
        return self::because('not_your_order', "IAD-69: a service request can only be opened for the caller's own order.");
    }

    public static function orderNotDelivered(): self
    {
        return self::because('order_not_delivered', 'IAD-69: a service request can only be opened for a delivered order.');
    }

    public static function invalidFault(): self
    {
        return self::because('invalid_fault', 'The fault type is not one of the offered kinds.');
    }

    public static function photoRequired(): self
    {
        return self::because('photo_required', 'IAD-71: at least one photo is required.');
    }

    public static function tooManyPhotos(int $max): self
    {
        return self::because('too_many_photos', "IAD-71: at most {$max} photos are allowed.", ['max' => $max]);
    }

    public static function descriptionTooShort(int $min): self
    {
        return self::because('description_too_short', "The description needs at least {$min} characters.", ['min' => $min]);
    }

    public static function notAllowed(string $from, string $to): self
    {
        return self::because('not_allowed', "A service request cannot move from {$from} to {$to}.");
    }

    public static function paidApprovalRequired(): self
    {
        return self::because('paid_approval_required', 'IAD-74: work outside the warranty needs the customer\'s recorded approval of the price.');
    }

    public static function partOrderNotFree(): self
    {
        return self::because('part_order_not_free', 'IAD-79: the warranty part order must cost nothing.');
    }

    public static function noteRequired(): self
    {
        return self::because('note_required', 'This move needs a note.');
    }

    public static function invalidLink(): self
    {
        return self::because('invalid_link', 'The appointment or order does not belong to this request (IAD-73, IAD-77).');
    }

    public static function videoInvalid(): self
    {
        return self::because('video_invalid', 'IAD-71: only MP4, MOV or WebM videos are accepted.');
    }

    public static function videoTooLarge(int $maxKilobytes): self
    {
        return self::because('video_too_large', "IAD-71: a video may be at most {$maxKilobytes} KB.", ['max' => intdiv($maxKilobytes, 1024)]);
    }
}
