<?php

declare(strict_types=1);

namespace App\Services\Measurement;

use App\Mail\MeasurementUpdatedMail;
use App\Models\Order;
use App\Services\Messaging\AfterResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Mails the customer which sizes of the order the team changed on site and what the price difference is. A mail failure never undoes the sizes.
 */
final readonly class MeasurementUpdateNotifier
{
    /**
     * @param  list<array{name: string, from: string, to: string}>  $lines
     */
    public function notify(Order $order, array $lines, int $differenceMinor): void
    {
        $email = DB::table('order_contacts')->where('order_id', $order->id)->value('email');

        if (! is_string($email) || $email === '') {
            return;
        }

        $state = match (true) {
            $differenceMinor > 0 => MeasurementUpdatedMail::STATE_UP,
            $differenceMinor < 0 => MeasurementUpdatedMail::STATE_DOWN,
            default => MeasurementUpdatedMail::STATE_SAME,
        };

        AfterResponse::run(static function () use ($email, $order, $lines, $differenceMinor, $state): void {
            try {
                Mail::to($email)->send(new MeasurementUpdatedMail($order, $lines, $differenceMinor, $state));
            } catch (Throwable $exception) {
                report($exception);
                Log::warning('The measurement update mail was not sent.', ['order' => $order->public_id, 'error' => class_basename($exception)]);
            }
        });
    }
}
