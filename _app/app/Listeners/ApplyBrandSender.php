<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use App\Settings\MessagingSettings;
use Illuminate\Mail\Events\MessageSending;
use Symfony\Component\Mime\Address;
use Throwable;

/**
 * Every outgoing e-mail is sent from the brand's own sender (`settings: messaging.mail_from_address`,
 * `messaging.mail_from_name`), so a brand move needs no `.env` change (BRM-01). A blank sender address falls back to the
 * contact e-mail and a blank name to the brand name, so the headers never keep an old brand (TD-051). When the settings cannot be read
 * (database down, alert mail) the sender configured in `.env` stays.
 */
final class ApplyBrandSender
{
    public function handle(MessageSending $event): void
    {
        try {
            $settings = app(MessagingSettings::class);
            $address = trim($settings->mail_from_address) !== '' ? trim($settings->mail_from_address) : trim(app(ContactSettings::class)->email);
            $name = trim($settings->mail_from_name) !== '' ? trim($settings->mail_from_name) : trim(app(GeneralSettings::class)->brand_name);

            if ($address !== '') {
                $event->message->from(new Address($address, $name));
            }
        } catch (Throwable $exception) {
            // A wrong sender in the settings must not stop every message: the `.env` sender stays, and the fault is reported.
            report($exception);
        }
    }
}
