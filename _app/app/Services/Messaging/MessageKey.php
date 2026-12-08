<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use Illuminate\Mail\Mailable;
use Symfony\Component\Mime\Email;

/**
 * The persistent identity of one message, `{template}:{subject}:{public_id}:{step}:{channel}` (BLD-46). A message that
 * already left under its key is not sent again; a failed one keeps its row and counts the next attempt.
 */
final class MessageKey
{
    public const string HEADER = 'X-Message-Key';

    private const int MAX_LENGTH = 190;

    public static function of(string $template, string $subject, string $publicId, string $step, string $channel): string
    {
        $key = implode(':', [$template, $subject, $publicId, $step, $channel]);

        return strlen($key) <= self::MAX_LENGTH ? $key : substr($key, 0, self::MAX_LENGTH - 41).':'.sha1($key);
    }

    /**
     * @template T of Mailable
     *
     * @param  T  $mailable
     * @return T
     */
    public static function tag(Mailable $mailable, string $key): Mailable
    {
        // An object instead of a closure: a queued message keeps its key when it is serialized.
        $mailable->withSymfonyMessage(new MessageKeyHeader($key));

        return $mailable;
    }

    public static function read(Email $message): ?string
    {
        $value = $message->getHeaders()->get(self::HEADER)?->getBodyAsString();

        return $value === null || $value === '' ? null : $value;
    }
}
