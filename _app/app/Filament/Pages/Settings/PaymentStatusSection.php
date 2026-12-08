<?php

declare(strict_types=1);

namespace App\Filament\Pages\Settings;

use App\Enums\PaymentMethod;
use App\Services\Localization\ShopClock;
use App\Services\Payments\AvailablePaymentMethods;
use App\Services\Regions\BaseCurrency;
use Carbon\CarbonImmutable;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\DB;

/**
 * The state of the payment setup as saved: methods offered, notice addresses and the last notice per provider.
 */
final class PaymentStatusSection
{
    private const array PROVIDERS = ['iyzico', 'paytr'];

    public static function make(): Section
    {
        $offered = static fn (): array => array_map(static fn (PaymentMethod $method): string => (string) __('admin.regions.payment_methods.'.$method->value), app(AvailablePaymentMethods::class)->forCurrency(app(BaseCurrency::class)->code()));
        $entries = [TextEntry::make('offered_methods')->label(__('order_ops.payment_status.offered'))->state($offered)->listWithLineBreaks()->placeholder(__('order_ops.payment_status.none'))->columnSpanFull()];

        foreach (self::PROVIDERS as $provider) {
            $entries[] = TextEntry::make('webhook_'.$provider)->label((string) __('order_ops.payment_status.address', ['provider' => __('order_ops.providers.'.$provider)]))->state(route('webhooks.payments', ['provider' => $provider]))->copyable();
            $entries[] = TextEntry::make('last_'.$provider)->label((string) __('order_ops.payment_status.last', ['provider' => __('order_ops.providers.'.$provider)]))->placeholder(__('order_ops.payment_status.never'))
                ->state(static function () use ($provider): ?string {
                    $last = DB::table('payment_webhook_events')->where('provider', $provider)->max('received_at');

                    return is_string($last) ? app(ShopClock::class)->panelDateTime(CarbonImmutable::parse($last, 'UTC')) : null;
                });
        }

        return Section::make(__('order_ops.payment_status.title'))->columns(['default' => 1, 'md' => 2])->schema($entries);
    }
}
