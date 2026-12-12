<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Jobs\SendPushNotification;
use App\Models\AppDevice;
use App\Models\Order;
use App\Services\Localization\MoneyFormatter;
use App\Services\Messaging\MessageKey;
use App\Services\Messaging\Push\PushTemplates;
use App\Services\Orders\OrderLinks;
use App\Settings\GeneralSettings;
use App\ValueObjects\Money;

/**
 * The push half of the order messages (spec 092): to every phone with the store app of the member who owns the order. A guest
 * order has no member, so no phone; the e-mail and the SMS still reach the guest.
 */
final readonly class OrderPush
{
    public function __construct(private PushTemplates $templates, private GeneralSettings $general, private OrderLinks $links, private MoneyFormatter $money) {}

    /**
     * @param  array<string, string>  $extra  further values of the text
     */
    public function send(string $templateKey, Order $order, string $step, array $extra = [], bool $unlessCancelled = false): void
    {
        if ($order->user_id === null || ! $this->templates->has($templateKey)) {
            return;
        }

        $variables = [
            'brand' => $this->general->brand_name,
            'number' => $order->order_number,
            'amount' => $this->money->format(Money::ofMinor($order->total_minor, $order->currency_code, $order->currency_exponent), $order->locale),
            ...$extra,
        ];
        $url = $this->links->signed($order);

        foreach (AppDevice::query()->reachable()->where('user_id', $order->user_id)->pluck('id') as $deviceId) {
            SendPushNotification::dispatch(
                (int) $deviceId, $templateKey, $order->locale, $variables, $url,
                MessageKey::of($templateKey, 'order', $order->public_id, $step, 'push').':'.$deviceId, $order->id, $unlessCancelled,
            )->afterCommit();
        }
    }
}
