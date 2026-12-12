<?php

declare(strict_types=1);

namespace App\Actions\Orders;

use App\Actions\Checkout\PlaceOrder;
use App\Data\Checkout\AddressData;
use App\Data\Checkout\CheckoutData;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Exceptions\Checkout\LegalAcceptanceRequiredException;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Models\Order;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Identity\EmailKey;
use App\Services\Legal\LegalAcceptances;
use App\Services\Localization\Locales;
use App\Services\Orders\ReplacementOrderBasket;
use App\Services\Payments\AvailablePaymentMethods;
use App\Services\Payments\BankTransferPayments;
use App\Services\Payments\CashOnDeliveryPayments;
use App\Settings\RegionSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The replacement order of a return exchange (T-3.5.03) or a free warranty part: staff place it for an existing order's customer.
 * It goes through the same services as the storefront (the same configuration check, cart and PlaceOrder with the same prices,
 * stock, tax and legal acceptance); only the channel is `exchange`, which carries the credit of the order it replaces. The member
 * whose e-mail matches is linked to the order afterwards.
 */
final readonly class PlaceReplacementOrder
{
    public function __construct(
        private ReplacementOrderBasket $basket,
        private PlaceOrder $placeOrder,
        private LegalAcceptances $legal,
        private AuditLogger $audit,
        private Locales $locales,
        private CashOnDeliveryPayments $cashOnDelivery,
        private BankTransferPayments $bankTransfers,
        private AvailablePaymentMethods $paymentMethods,
        private RegionSettings $regions,
    ) {}

    /**
     * Every line is checked first, so one invalid line stops the whole order before the cart exists.
     * `$zoneId` pins the cart to the zone (so the currency) of the order it replaces.
     *
     * @param  list<array{product_id: int, variant_id: int, width_mm: ?int, height_mm: ?int, option_ids: list<int>, quantity: int}>  $lines
     * @param  array{first_name: string, last_name: string, email: ?string, phone: ?string, province: string, district: string, address: string, country_code?: string, neighbourhood?: ?string, address_line2?: ?string, postal_code?: ?string, company_name?: ?string, tax_office?: ?string, tax_number?: ?string, locale?: string}  $customer
     *
     * @throws InvalidConfigurationException
     * @throws LegalAcceptanceRequiredException
     */
    public function handle(array $customer, array $lines, PaymentMethod $method, User $actor, int $replacedOrderId, int $creditNetMinor, ?int $zoneId = null): Order
    {
        $locale = $customer['locale'] ?? $this->locales->default()->code;
        $cart = $this->basket->open($lines, $locale, $zoneId);

        $accepted = array_values(array_map(static fn (array $doc): string => $doc['code'], $this->legal->required($locale)));
        $email = $customer['email'] === null || trim($customer['email']) === '' ? null : EmailKey::of($customer['email']);
        $address = new AddressData(
            $customer['country_code'] ?? $this->regions->default_country, $customer['province'], $customer['district'], $customer['address'], $customer['first_name'], $customer['last_name'],
            $customer['company_name'] ?? null, $customer['tax_office'] ?? null, $customer['tax_number'] ?? null, $customer['neighbourhood'] ?? null,
            $customer['address_line2'] ?? null, $customer['postal_code'] ?? null, phone: $customer['phone'],
        );
        $order = $this->placeOrder->handle($cart, new CheckoutData(
            'replacement:'.Str::ulid(), $email, $customer['phone'], $customer['first_name'], $customer['last_name'], $address, null, $method, null,
            acceptedLegalCodes: $accepted, source: OrderSource::Exchange->value, exchangeOfOrderId: $replacedOrderId, exchangeCreditNetMinor: $creditNetMinor,
            actorUserId: $actor->id,
        ));

        // Staff channels open their own payment (CheckoutPaymentOpener leaves them out): without this record the order
        // never reaches the review queue and nobody could mark it paid.
        if ($method === PaymentMethod::CashOnDelivery && $order->status === OrderStatus::PendingPayment) {
            $this->cashOnDelivery->start($order);
        }

        // The storefront's own rule: a transfer needs the method switched on and a shop account in the order's currency.
        if ($method === PaymentMethod::BankTransfer && $order->status === OrderStatus::PendingPayment && $order->total_minor > 0
            && in_array(PaymentMethod::BankTransfer, $this->paymentMethods->forCurrency($order->currency_code), true)) {
            $this->bankTransfers->startOnce($order);
        }

        // Only a verified address proves the account is the customer's; an unverified one is claimed when it is verified (ClaimGuestOrders, ADR-0018).
        $member = $email === null ? null : User::query()->where('email_key', EmailKey::of($email))->whereNotNull('email_verified_at')->first();

        if ($member instanceof User) {
            DB::table('orders')->where('id', $order->id)->update(['user_id' => $member->id]);
        }

        $this->audit->record('order', 'replacement_order_placed', 'Replacement order placed', ['order' => $order->public_id, 'channel' => OrderSource::Exchange->value, 'payment' => $method->value, 'lines' => count($lines)], $order, $actor);

        return $order->refresh();
    }
}
