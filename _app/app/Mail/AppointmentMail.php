<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Appointment;
use App\Services\Services\IcsCalendar;
use App\Settings\GeneralSettings;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Appointment notices to the customer: requested, confirmed, rescheduled, cancelled, reminder (HZM-24). Transactional. A notice
 * about a fixed time carries the visit as a calendar file (HZM-26); the time is shown in the shop's time zone.
 */
final class AppointmentMail extends ShopMail
{
    /** Events that carry a calendar file: the customer has a fixed time to put in the diary (HZM-26). */
    private const array CALENDAR_EVENTS = ['confirmed', 'rescheduled', 'reminder'];

    public function __construct(public readonly Appointment $appointment, public readonly string $event) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.appointment.subject.'.$this->event, [], $this->appointment->locale));
    }

    public function content(): Content
    {
        $general = app(GeneralSettings::class);
        $start = $this->appointment->scheduled_start_at?->copy()->setTimezone($general->timezone);
        $when = null;

        if ($start !== null) {
            $start->locale($this->appointment->locale);
            $when = $start->isoFormat('LLLL');
        }

        return new Content(view: 'mail.appointment', text: 'mail.appointment-text', with: [
            'brand' => $general->brand_name,
            'locale' => $this->appointment->locale,
            'event' => $this->event,
            'name' => $this->appointment->contact_name,
            'kind' => $this->appointment->kind,
            'when' => $when,
        ]);
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        if (! in_array($this->event, self::CALENDAR_EVENTS, true) || $this->appointment->scheduled_start_at === null || $this->appointment->scheduled_end_at === null) {
            return [];
        }

        $ics = app(IcsCalendar::class)->event($this->appointment->public_id, __('mail.appointment.kind.'.$this->appointment->kind, [], $this->appointment->locale), $this->appointment->scheduled_start_at, $this->appointment->scheduled_end_at);

        return [Attachment::fromData(static fn (): string => $ics, 'appointment.ics')->withMime('text/calendar')];
    }

    #[\Override]
    protected function messageLocale(): string
    {
        return $this->appointment->locale;
    }
}
