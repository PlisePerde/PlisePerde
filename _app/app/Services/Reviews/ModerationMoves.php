<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Exceptions\Reviews\ReviewException;

/**
 * The moderation moves product reviews and store reviews share: action => [states it may start from, state it ends in], and
 * the reason a move needs.
 */
final class ModerationMoves
{
    public const array MOVES = [
        'approve' => [['pending', 'hidden'], 'approved'],
        'reject' => [['pending'], 'rejected'],
        'hide' => [['approved'], 'hidden'],
    ];

    /**
     * A rejection needs one of the listed reasons (YRM-16), hiding a sentence of why (YRM-20); approval needs none.
     *
     * @throws ReviewException
     */
    public static function reason(string $action, ?string $reason): ?string
    {
        $reason = trim((string) $reason);

        return match ($action) {
            'reject' => in_array($reason, ReviewService::REJECT_REASONS, true) ? $reason : throw ReviewException::reasonRequired(),
            'hide' => $reason === '' || mb_strlen($reason) > config()->integer('reviews.hide_reason_max_chars') ? throw ReviewException::hideReasonRequired() : $reason,
            default => null,
        };
    }
}
