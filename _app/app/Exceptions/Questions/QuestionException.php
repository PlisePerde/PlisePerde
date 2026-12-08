<?php

declare(strict_types=1);

namespace App\Exceptions\Questions;

use App\Exceptions\Concerns\HasUserMessage;
use RuntimeException;

/**
 * A product question that cannot be accepted or moderated; the message names the problem.
 */
final class QuestionException extends RuntimeException
{
    use HasUserMessage;

    private const string FAILURE_GROUP = 'question';

    public static function badLength(int $max): self
    {
        return self::because('bad_length', "The question must have 1 to {$max} characters.", ['max' => $max]);
    }

    public static function needsContact(): self
    {
        return self::because('needs_contact', 'A question needs a signed-in member or an e-mail address.');
    }

    public static function notAllowed(string $from, string $to): self
    {
        return self::because('not_allowed', "A question cannot move from {$from} to {$to}.");
    }

    public static function reasonRequired(): self
    {
        return self::because('reason_required', 'YRM-41: rejecting a question needs one of the listed reasons.');
    }

    public static function emptyQuestion(): self
    {
        return self::because('empty_question', 'A question keeps a text.');
    }

    public static function emptyAnswer(): self
    {
        return self::because('empty_answer', 'A published question needs an answer.');
    }
}
