<?php

declare(strict_types=1);

namespace App\Services\Messaging\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;

/**
 * Sends one message and tells the caller whether the gate let it go. A caller that marks something as sent (a claim, a
 * run, a code the person must receive) needs this answer: a refused message raises no error.
 */
final readonly class MailDispatcher
{
    public function __construct(private OutgoingMailTracker $tracker) {}

    /**
     * @return bool false when the gate held the message back; true when it left (or had already left under its key)
     *
     * @throws \Throwable when the mail server refuses or cannot be reached
     */
    public function send(string $recipient, Mailable $mailable): bool
    {
        $refusals = $this->tracker->refusals();
        Mail::to($recipient)->send($mailable);

        return $this->tracker->refusals() === $refusals;
    }
}
