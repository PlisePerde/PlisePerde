<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Models\Order;
use App\Services\Localization\MoneyFormatter;
use App\Services\Messaging\MessageKey;
use App\Services\Messaging\RecipientTimezone;
use App\Services\Messaging\TransactionalSms;
use App\Services\Orders\OrderLinks;
use App\Settings\GeneralSettings;
use App\Settings\MessagingSettings;
use App\ValueObjects\Money;
use Illuminate\Support\Facades\DB;

/**
 * The SMS half of the order messages (order_received, shipped, order_cancelled, bank_transfer_instructions,
 * bank_transfer_expired and the optional in_production, payment_failed, delivery_date_changed, return_status), to the phone number the order was placed with.
 */
final readonly class OrderSms
{
    /** Optional texts that cost money per message: each has its own switch, off until a manager turns it on (CK-028). */
    private const array OPTIONAL = [
        'order_in_production' => 'sms_in_production_enabled',
        'payment_failed' => 'sms_payment_failed_enabled',
        'delivery_date_changed' => 'sms_delivery_date_changed_enabled',
        'return_status' => 'sms_return_status_enabled',
    ];

    public function __construct(private TransactionalSms $sms, private GeneralSettings $general, private RecipientTimezone $zones, private OrderLinks $links, private MoneyFormatter $money, private MessagingSettings $messaging) {}

    /**
     * @param  array<string, string>  $extra  further values of the text
     */
    public function send(string $templateKey, Order $order, string $step, array $extra = [], bool $unlessCancelled = false): void
    {
        if (isset(self::OPTIONAL[$templateKey]) && ! (bool) $this->messaging->{self::OPTIONAL[$templateKey]}) {
            return;
        }

        $phone = DB::table('order_contacts')->where('order_id', $order->id)->value('phone');

        $variables = [
            'brand' => $this->general->brand_name,
            'number' => $order->order_number,
            'amount' => $this->money->format(Money::ofMinor($order->total_minor, $order->currency_code, $order->currency_exponent), $order->locale),
            'link' => $this->links->signed($order),
            ...$extra,
        ];

        $this->sms->queue(
            $templateKey, $order->locale, is_string($phone) ? $phone : null, $variables, MessageKey::of($templateKey, 'order', $order->public_id, $step, 'sms'),
            $order->id, $this->zones->forOrder($order->id, $order->user_id), $unlessCancelled,
        );
    }
}
