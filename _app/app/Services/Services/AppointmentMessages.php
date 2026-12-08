<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Enums\AppointmentStatus;
use App\Mail\AppointmentMail;
use App\Models\Appointment;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\ShopClock;
use App\Services\Messaging\MessageKey;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

/**
 * What was sent to the visitor about one visit, read from the message log by the visit's own message keys, and sending the
 * confirmation again (docs/06-panels/blueprints/admin-appointments.md, S-04).
 */
final readonly class AppointmentMessages
{
    private const array RESENDABLE = [AppointmentStatus::Confirmed, AppointmentStatus::Rescheduled];

    public function __construct(private ShopClock $clock, private AuditLogger $audit) {}

    /**
     * @return list<array{at: string, template: string, channel: string, status: string}> no recipient is read
     */
    public function of(Appointment $appointment): array
    {
        return array_values(DB::table('message_logs')->whereLike('dedup_key', '%:appointment:'.$appointment->public_id.':%')->orderBy('id')->limit(100)
            ->get(['template_key', 'channel', 'status', 'queued_at', 'sent_at'])
            ->map(function (object $row): array {
                $template = 'mail_templates.'.$row->template_key;

                return [
                    'at' => $this->clock->panelDateTime(($row->sent_at ?? $row->queued_at).' UTC'),
                    'template' => trans()->has($template) ? (string) __($template) : (string) $row->template_key,
                    'channel' => (string) $row->channel,
                    'status' => trans()->has('order_ops.appointment.message_statuses.'.$row->status) ? (string) __('order_ops.appointment.message_statuses.'.$row->status) : (string) $row->status,
                ];
            })->all());
    }

    public function mayResend(Appointment $appointment): bool
    {
        return $appointment->contact_email !== null && in_array(AppointmentStatus::tryFrom($appointment->status), self::RESENDABLE, true);
    }

    /**
     * @return string `sent`, `limited` or `failed`
     */
    public function resend(Appointment $appointment, User $actor): string
    {
        if (! $this->mayResend($appointment)) {
            return 'failed';
        }

        $limit = 'appointment-resend:'.$appointment->id;

        if (RateLimiter::tooManyAttempts($limit, config()->integer('appointments.resend_limit_per_hour'))) {
            return 'limited';
        }

        RateLimiter::hit($limit, 3600);

        try {
            Mail::to((string) $appointment->contact_email)->send(MessageKey::tag(new AppointmentMail($appointment, $appointment->status), MessageKey::of('appointment', 'appointment', $appointment->public_id, 'again-'.Str::ulid(), 'mail')));
        } catch (Throwable $exception) {
            report($exception);

            return 'failed';
        }

        $this->audit->record('appointments', 'confirmation_resent', 'Appointment confirmation sent again', ['appointment' => $appointment->public_id], $appointment, $actor);

        return 'sent';
    }
}
