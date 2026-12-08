<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Contracts\SmsProvider;
use App\Enums\OrderStatus;
use App\Enums\OtpResult;
use App\Exceptions\Identity\OtpThrottledException;
use App\Exceptions\Messaging\OtpDeliveryException;
use App\Models\Order;
use App\Services\Identity\OtpService;
use App\Services\Identity\PhoneNormalizer;
use App\Services\Messaging\OtpDelivery;
use App\Services\Messaging\SmsProviders;
use App\Services\Orders\OrderNumberFormat;
use App\Settings\MessagingSettings;
use Illuminate\Support\Facades\DB;

/**
 * The way into the review form for a guest who has no signed invitation link (YRM-05): the order number and the phone number given
 * at checkout, proved with a one-time code sent by SMS. A verified code ends in the same signed, review-only link the invitation
 * carries (YRM-06), so the form itself has one door.
 */
final readonly class ReviewAccess
{
    public const string PURPOSE = 'review_access';

    public function __construct(
        private OrderNumberFormat $numbers,
        private PhoneNormalizer $phones,
        private OtpDelivery $delivery,
        private OtpService $otp,
        private ReviewLinks $links,
        private MessagingSettings $messaging,
        private SmsProviders $sms,
    ) {}

    /**
     * Whether a code can be sent by SMS at all. It does not depend on the order, so asking it reveals nothing about one.
     */
    public function canSendCode(): bool
    {
        return (bool) $this->messaging->sms_otp_enabled && $this->sms->active() instanceof SmsProvider;
    }

    /**
     * @return string|null the E.164 number the order was placed with; null when the pair does not belong to a reviewable order
     */
    public function recipientFor(string $orderNumber, string $phone): ?string
    {
        $number = $this->numbers->normalize($orderNumber);
        $e164 = $this->phones->toE164($phone);

        if ($number === null || $e164 === null) {
            return null;
        }

        $order = $this->order($number);

        return $order instanceof Order && $this->phoneBelongsTo($order, $e164, trim($phone)) ? $e164 : null;
    }

    /**
     * @throws OtpDeliveryException
     * @throws OtpThrottledException
     */
    public function sendCode(string $recipient, string $locale, ?string $ip): void
    {
        $this->delivery->send(self::PURPOSE, 'sms', $recipient, $locale, null, $ip);
    }

    /**
     * @return string|null the signed review link when the code is right
     */
    public function verify(string $orderNumber, string $recipient, string $code): ?string
    {
        $number = $this->numbers->normalize($orderNumber);
        $order = $number === null ? null : $this->order($number);

        if (! $order instanceof Order || ! $this->phoneBelongsTo($order, $recipient, $recipient)) {
            return null;
        }

        return $this->otp->verify(self::PURPOSE, 'sms', $recipient, $code) === OtpResult::Verified ? $this->links->signed($order) : null;
    }

    private function order(string $number): ?Order
    {
        return Order::query()->where('order_number', $number)->whereIn('status', OrderStatus::receivedValues())->first();
    }

    private function phoneBelongsTo(Order $order, string $e164, string $written): bool
    {
        return DB::table('order_contacts')->where('order_id', $order->id)->whereIn('phone', array_unique([$e164, $written]))->exists();
    }
}
