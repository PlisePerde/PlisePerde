<?php

declare(strict_types=1);

namespace App\Services\Contact;

use App\Mail\ContactReceivedMail;
use App\Models\ContactMessage;
use App\Services\Messaging\MessageKey;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * The automatic "we received your message" mail of the contact form (CK-028). Only a message with an e-mail address gets one
 * (a callback request may carry a phone number only); it is sent once per message, and a mail failure never undoes the message.
 */
final class ContactAcknowledgement
{
    public function send(ContactMessage $message): void
    {
        $email = (string) $message->email;

        if ($email === '') {
            return;
        }

        try {
            Mail::to($email)->queue(MessageKey::tag(new ContactReceivedMail($message->locale, $message->name), MessageKey::of('contact_received', 'contact', $message->public_id, '1', 'mail')));
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
