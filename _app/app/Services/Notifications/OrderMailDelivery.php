<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Models\Order;
use App\Services\Messaging\MessageKey;
use App\Services\Messaging\NotificationTemplates;
use Closure;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends one outbox event's e-mail to the order's contact once: the relay delivers at least once, so the event is remembered. A
 * failed send forgets it again and is thrown, so the relay tries later.
 */
final readonly class OrderMailDelivery
{
    public function __construct(private NotificationTemplates $templates) {}

    /**
     * @param  string|null  $step  what makes this message one of a kind for the order (BLD-46); the event itself when not given
     * @param  (Closure(): void)|null  $alongside  more news of the same event, told once together with the e-mail
     */
    public function once(string $eventId, Order $order, Mailable $mail, ?Closure $alongside = null, ?string $step = null): void
    {
        $email = DB::table('order_contacts')->where('order_id', $order->id)->value('email');

        if (! is_string($email) || $email === '') {
            return;
        }

        $marker = 'notified:'.$eventId;

        if (! cache()->add($marker, true, now()->addDays(config()->integer('notification_limits.event_marker_days')))) {
            return;
        }

        try {
            $template = $this->templates->keyFor($mail::class) ?? class_basename($mail);
            Mail::to($email)->send(MessageKey::tag($mail, MessageKey::of($template, 'order', $order->public_id, $step ?? $eventId, 'mail')));

            if ($alongside instanceof Closure) {
                $alongside();
            }
        } catch (Throwable $exception) {
            cache()->forget($marker);
            report($exception);

            throw $exception;
        }
    }
}
