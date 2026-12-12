<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Contracts\OutboxHandler;
use App\Mail\InstallationCompletedMail;
use App\Models\Appointment;
use App\Models\Order;
use App\Services\Identity\EmailKey;
use App\Services\Messaging\ConsentGate;
use App\Services\Messaging\MessageKey;
use App\Services\Outbox\HandledEvents;
use App\Services\Reviews\ReviewInvitePreference;
use App\Services\Reviews\ReviewLinks;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Tells the customer their installation is complete and asks how it went (CK-028). A service notice, so it is transactional and
 * needs no marketing permission; the satisfaction link is left out for someone who opted out of review requests (YRM-37). Once per
 * visit: the event marker keeps a repeated delivery from mailing twice and the persistent message key backs it up.
 */
final readonly class InstallationCompletedHandler implements OutboxHandler
{
    public const string TOPIC = 'installation.completed';

    public function __construct(private ReviewLinks $links, private ReviewInvitePreference $preference, private ConsentGate $gate, private HandledEvents $handled) {}

    public function handle(string $eventId, array $payload): void
    {
        $appointment = Appointment::query()->where('public_id', (string) ($payload['appointment_public_id'] ?? ''))->first();
        $email = $appointment?->contact_email;

        if (! $appointment instanceof Appointment || ! is_string($email) || $email === '' || ! $this->gate->transactional('email', EmailKey::of($email))->allowed) {
            return;
        }

        $marker = 'notified:'.$eventId;

        if (! $this->handled->claim($marker)) {
            return;
        }

        try {
            Mail::to($email)->send(MessageKey::tag(new InstallationCompletedMail($appointment, $this->satisfactionLink($appointment, $email)), MessageKey::of('installation_completed', 'appointment', $appointment->public_id, '1', 'mail')));
        } catch (Throwable $exception) {
            $this->handled->release($marker);

            throw $exception;
        }
    }

    private function satisfactionLink(Appointment $appointment, string $email): ?string
    {
        $order = $appointment->order_id === null ? null : Order::query()->find($appointment->order_id);

        return $order instanceof Order && $this->preference->allows($email) ? $this->links->signed($order) : null;
    }
}
