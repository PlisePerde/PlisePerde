<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Contracts\SmsProvider;
use App\Mail\AppointmentMail;
use App\Models\Appointment;
use App\Services\Identity\PhoneNormalizer;
use App\Services\Messaging\MessageKey;
use App\Services\Messaging\SmsProviders;
use App\Services\Notifications\MemberNews;
use App\Settings\MessagingSettings;
use Illuminate\Support\Facades\Mail;

/**
 * Chooses how one reminder reaches the customer (HZM-24): the e-mail they gave; without one, a text message to their mobile
 * phone when text messages are switched on. Both are transactional (notifications.md); the text message takes the queued
 * transactional pipeline (quiet hours, delivery log, persistent key).
 */
final readonly class AppointmentReminderDelivery
{
    public function __construct(private AppointmentSms $sms, private PhoneNormalizer $phones, private MessagingSettings $messaging, private SmsProviders $carriers, private MemberNews $news) {}

    /**
     * @return bool false when there is no channel for this customer
     */
    public function send(Appointment $appointment, int $hoursBefore): bool
    {
        $this->news->appointment($appointment, 'reminder', 'reminder-'.$hoursBefore.'h-'.$appointment->version);

        if (($appointment->contact_email ?? '') !== '') {
            Mail::to((string) $appointment->contact_email)->send(MessageKey::tag(new AppointmentMail($appointment, 'reminder'), MessageKey::of('appointment_reminder', 'appointment', $appointment->public_id, $hoursBefore.'h-'.$appointment->version, 'mail')));

            return true;
        }

        $phone = $this->phones->toE164($appointment->contact_phone);

        if (! $this->messaging->sms_enabled || ! $this->carriers->active() instanceof SmsProvider || $appointment->scheduled_start_at === null || $phone === null || ! $this->phones->canReceiveSms($phone)) {
            return false;
        }

        $this->sms->reminder($appointment, $hoursBefore);

        return true;
    }
}
