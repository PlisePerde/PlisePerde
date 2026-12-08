<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Data\Checkout\CheckoutData;
use App\Data\Checkout\OrderDraft;
use App\Enums\CartStatus;
use App\Enums\OrderActor;
use App\Enums\OrderAddressKind;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\OrderTransitionReason;
use App\Enums\PaymentMethod;
use App\Enums\ProductType;
use App\Enums\TaxMode;
use App\Exceptions\Checkout\CartNotReadyException;
use App\Exceptions\Checkout\CheckoutConflictException;
use App\Exceptions\Checkout\LegalAcceptanceRequiredException;
use App\Exceptions\Inventory\InsufficientStockException;
use App\Exceptions\Production\RecipeException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\FxRate;
use App\Models\Order;
use App\Services\Automations\AbandonedCheckouts;
use App\Services\Cart\CartService;
use App\Services\Checkout\CheckoutPaymentOpener;
use App\Services\Checkout\OrderDraftBuilder;
use App\Services\Checkout\OrderPromotions;
use App\Services\Checkout\OrderRecorder;
use App\Services\Database\RetriedTransaction;
use App\Services\Documents\OrderConfirmationHandler;
use App\Services\Legal\CommercialInfo;
use App\Services\Legal\LateDelivery;
use App\Services\Legal\LegalAcceptances;
use App\Services\Legal\ServiceEarlyStartConsent;
use App\Services\Offers\OfferTracker;
use App\Services\Orders\ImportCharges;
use App\Services\Orders\OrderNumberGenerator;
use App\Services\Orders\OrderStatusTransitionService;
use App\Services\Outbox\Outbox;
use App\Services\Payments\DomesticZones;
use App\Services\Services\OrderAppointments;
use App\Settings\PaymentSettings;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Turns a cart into one pending-payment order in a single transaction. The client sends choices, never amounts:
 * every line is validated and priced again here (MSF-06). The same request key returns the same order (SCO-04).
 */
final readonly class PlaceOrder
{
    /** Marks the order row between its insert and the moment it takes its number, inside one transaction; never committed. */
    private const string UNNUMBERED_PREFIX = '~';

    private const int UNNUMBERED_LENGTH = 19;

    public function __construct(
        private OrderDraftBuilder $drafts,
        private OrderNumberGenerator $numbers,
        private PaymentSettings $payments,
        private LegalAcceptances $legal,
        private AbandonedCheckouts $abandoned,
        private OrderPromotions $promotions,
        private OrderRecorder $recorder,
        private OrderAppointments $appointments,
        private CommercialInfo $commercial,
        private CartService $carts,
        private OfferTracker $offers,
        private CheckoutPaymentOpener $paymentOpener,
        private Outbox $outbox,
        private OrderStatusTransitionService $transitions,
        private DomesticZones $zones,
        private RetriedTransaction $transaction,
        private LateDelivery $lateDelivery,
        private ServiceEarlyStartConsent $earlyStartConsent,
        private ImportCharges $importCharges,
    ) {}

    /**
     * @throws CheckoutConflictException the key was used with different content
     * @throws CartNotReadyException a price changed since it was shown (the cart is priced again), or the cart cannot be ordered
     * @throws RecipeException a configuration the recipe cannot produce
     * @throws InsufficientStockException material stock does not cover the order
     * @throws LegalAcceptanceRequiredException a published document that needs acceptance was not accepted
     */
    public function handle(Cart $cart, CheckoutData $data): Order
    {
        try {
            return $this->place($cart, $data);
        } catch (CartNotReadyException $exception) {
            // The order was rolled back; the cart now takes the current prices so the customer confirms the new total (SPT-36).
            if ($exception->asksForNewConfirmation()) {
                $this->carts->reprice($cart);
            }

            throw $exception;
        }
    }

    /**
     * The transaction of SPT-35. The cart is claimed first with its version (`WHERE status = 'active' AND version = ?`), and every
     * later write follows the global lock order: cart, order, promotion codes and counters, payment rows, stock levels (DBA-17).
     * A step that fails rolls everything back. Nothing outside the database is called in here.
     */
    private function place(Cart $cart, CheckoutData $data): Order
    {
        return $this->transaction->run(function () use ($cart, $data): Order {
            $locked = Cart::query()->lockForUpdate()->findOrFail($cart->id);
            // A converted cart was claimed once: its order was made from the version before that claim.
            $digest = $data->digest($locked->status === CartStatus::Converted ? $locked->version - 1 : $locked->version, (int) $locked->zone_id, $locked->currency_code);

            $existing = DB::table('checkout_requests')->where('cart_id', $locked->id)->where('request_key', $data->requestKey)->first();

            if ($existing !== null) {
                if ($existing->request_hash !== $digest) {
                    throw new CheckoutConflictException('The request key was already used with different content.');
                }

                return Order::query()->findOrFail((int) $existing->order_id);
            }

            if ($locked->status !== CartStatus::Active) {
                $orderId = DB::table('orders')->where('cart_id', $locked->id)->value('id');

                throw $orderId === null ? CartNotReadyException::notActive() : CartNotReadyException::alreadyOrdered((int) $orderId);
            }

            // The customer confirms the cart they saw: another tab or request that changed it since sends them back to look again.
            if ($data->cartVersion !== null && $data->cartVersion !== $locked->version) {
                throw CartNotReadyException::cartChanged();
            }

            $this->assertShopTakesOrders($locked, $data);
            $this->claim($locked);

            $items = CartItem::query()->where('cart_id', $locked->id)->orderBy('id')->get();

            if ($items->isEmpty()) {
                throw CartNotReadyException::empty();
            }

            // A price change that races this order waits for it, or the order sees the new price and refuses the shown one:
            // every price write bumps `products.price_version` on the same row (contract.md §5). SQLite serialises writers itself.
            DB::table('products')->whereIn('id', $items->pluck('product_id')->filter()->unique()->sort()->values()->all())->orderBy('id')->sharedLock()->pluck('price_version');

            $order = $this->create($locked, $items, $data);

            DB::table('checkout_requests')->insert([
                'cart_id' => $locked->id,
                'request_key' => $data->requestKey,
                'request_hash' => $digest,
                'order_id' => $order->id,
                'created_at' => now(),
            ]);

            return $this->settleZeroTotal($order, $data);
        });
    }

    private function assertShopTakesOrders(Cart $cart, CheckoutData $data): void
    {
        // Card payment and cash on delivery exist only in the home market (personas.md, ODM-35); an exchange settles itself.
        if (($data->paymentMethod->isCard() || $data->paymentMethod === PaymentMethod::CashOnDelivery) && $data->source !== OrderSource::Exchange->value && ! $this->zones->isDomestic($cart->zone_id)) {
            throw CartNotReadyException::paymentMethodNotInRegion();
        }

        // TCB-04: in production the shop takes no order while a required seller detail is missing (a draft of the contract needs them)
        if (app()->isProduction() && ! $this->commercial->isComplete()) {
            throw CartNotReadyException::commercialInfoMissing();
        }

        // YSL-09: no order in a language whose contract has no approved text
        if (! $this->legal->isOpenIn($cart->locale)) {
            throw CartNotReadyException::legalTextUnavailable();
        }

        if ($data->email === null && $data->phone === null) {
            throw CartNotReadyException::missingContact();
        }
    }

    /**
     * SPT-37: the one conditional claim of the cart. It holds even where no row lock exists, so a cart changed after it was read, or
     * claimed by another request, makes no order.
     */
    private function claim(Cart $cart): void
    {
        $claimed = DB::table('carts')->where('id', $cart->id)->where('status', CartStatus::Active->value)->where('version', $cart->version)
            ->update(['version' => $cart->version + 1, 'updated_at' => now()]);

        if ($claimed !== 1) {
            throw CartNotReadyException::cartChanged();
        }
    }

    /**
     * ODM-06: a permitted zero-total order is placed in the checkout transaction (placing allocates its stock, SPR-11) and no payment
     * is planned. An exchange settles its own zero total under the staff member who made it.
     */
    private function settleZeroTotal(Order $order, CheckoutData $data): Order
    {
        if ($order->total_minor !== 0 || $data->source === OrderSource::Exchange->value) {
            return $order;
        }

        return $this->transitions->transition($order, OrderStatus::Placed, OrderTransitionReason::ZeroAmount->value, OrderActor::System->value);
    }

    /**
     * @param  Collection<int, CartItem>  $items
     */
    private function create(Cart $cart, Collection $items, CheckoutData $data): Order
    {
        $draft = $this->drafts->build($cart, $items, $data);
        $lateConsent = $this->lateConsent($cart, $draft, $data);
        $earlyStart = $this->serviceEarlyStart($cart, $draft, $data);
        $zone = $draft->zone;
        $rate = $draft->rate;
        $lines = $draft->lines;
        $now = now();
        $order = new Order([
            // The real number is taken last (below), so the shared counter row is the last lock of the checkout (SCO-16a).
            'order_number' => self::UNNUMBERED_PREFIX.Str::random(self::UNNUMBERED_LENGTH),
            'source' => $data->source,
            'exchange_of_order_id' => $data->exchangeOfOrderId,
            'cart_id' => $cart->id,
            'user_id' => $cart->user_id,
            'zone_id' => $zone->id,
            'locale' => $cart->locale,
            'status' => OrderStatus::PendingPayment,
            'currency_code' => $zone->currency_code,
            'currency_exponent' => $draft->currencyExponent,
            'fx_rate_id' => $rate?->id,
            'fx_rate_numerator' => $rate?->rate_numerator,
            'fx_rate_denominator' => $rate?->rate_denominator,
            'fx_rate_source' => $rate?->source,
            'fx_rate_kind' => $rate?->rate_kind,
            'fx_rate_date' => $rate?->rate_date,
            // FYT-39: the margin that went into the foreign amounts, kept beside the rate.
            'fx_margin_basis_points' => $rate instanceof FxRate ? $draft->fxMarginBasisPoints : null,
            'pricing_policy_version' => (string) config()->integer('pricing.policy_version'),
            'tax_mode' => $zone->tax_mode ?? TaxMode::Domestic->value,
            'prices_include_tax' => $zone->prices_include_tax,
            'subtotal_minor' => $draft->subtotalMinor,
            'discount_minor' => $draft->discountMinor,
            'shipping_gross_minor' => $draft->shippingGrossMinor,
            'shipping_discount_minor' => $draft->shippingDiscountMinor,
            'shipping_net_minor' => $draft->shippingNetMinor(),
            'cash_on_delivery_fee_minor' => 0,
            'tax_minor' => $draft->taxMinor,
            'total_minor' => $draft->totalMinor(),
            'payment_method' => $data->paymentMethod,
            'payment_due_at' => $draft->totalMinor() === 0 ? null : $this->paymentDueAt($data),
            'carrier_code' => $draft->offer?->carrierCode,
            'shipping_service_code' => null,
            'promised_delivery_date' => $draft->promisedDate?->toDateString(),
            'requested_delivery_date' => $draft->requestedDate?->toDateString(),
            'customer_note' => $data->customerNote,
            'import_charges_payer' => $this->importCharges->payerFor($zone->id)?->value,
            ...$lateConsent,
            ...$earlyStart,
        ]);
        $order->save();

        $written = [];

        foreach ($lines as $lineNo => $line) {
            $written[] = $this->recorder->line($order, $lineNo, $line);
        }

        $this->offers->ordered($order, $lines);

        $this->recorder->linkServiceLines($order, $lines);
        $this->appointments->openFor($order, array_values(array_map(static fn (array $line): int => $line['item']->product_id, array_filter($lines, static fn (array $line): bool => $line['config']->product->type === ProductType::Service))), $data, $draft->provinceId, $draft->districtId);

        $this->promotions->redeem($draft->applied, $order->id, $draft->customerKey, $draft->shippingDiscountMinor, $draft->buyerKeys);
        // After the counters are claimed: these rows reference the promotions, and their shared foreign key lock taken first would
        // deadlock two buyers of the same code on MySQL (DBA-17).
        $this->recorder->discounts($order->id, $draft->discountRecords);

        if ($draft->shippingRate !== null && $draft->shippingNetMinor() > 0) {
            $this->recorder->shippingTaxLine($order->id, $draft->shippingRate, $draft->shippingGrossMinor, $draft->shippingTaxMinor);
        }

        $this->recorder->contact($order, $data);
        $this->recorder->address($order->id, OrderAddressKind::Shipping->value, $data->shipping);
        $this->recorder->address($order->id, OrderAddressKind::Billing->value, $data->billing ?? $data->shipping);
        DB::table('carts')->where('id', $cart->id)->update(['status' => CartStatus::Converted->value, 'updated_at' => $now]);
        $this->abandoned->markRecovered($cart->id, $order->id);

        $this->paymentOpener->open($order, $data);
        // Stock comes after the payment rows in the global lock order (DBA-17); the whole order's materials are taken together in material order.
        $this->recorder->reserve($order, $written);

        // Every other lock is taken above; the year's counter row comes last and is held until the commit (SCO-16a).
        $order->forceFill(['order_number' => $this->numbers->next()])->save();

        // Recorded after the number, contact, addresses and lines exist, because the filled copy shows them (YSL-19).
        $this->legal->record($order, $data->acceptedLegalCodes, $data->ip, $data->userAgent, $data->legalFingerprint);

        DB::table('order_status_history')->insert([
            'order_id' => $order->id,
            'from_status' => null,
            'to_status' => OrderStatus::PendingPayment->value,
            'operation_key' => 'order:'.$order->id.':created',
            'reason_code' => $this->createdReason($data),
            'actor_type' => (OrderSource::tryFrom($order->source) ?? OrderSource::Storefront)->historyActor()->value,
            'actor_user_id' => $data->actorUserId,
            'occurred_at' => $now,
        ]);
        $this->outbox->publish('order.status_changed', 'order:'.$order->public_id, ['v' => 1, 'order_public_id' => $order->public_id, 'from' => null, 'to' => OrderStatus::PendingPayment->value], 1);
        // The order confirmation file is made from the order as it was placed (documents.md §1).
        $this->outbox->publish(OrderConfirmationHandler::TOPIC, 'document:order-confirmation:'.$order->public_id, ['v' => 1, 'order_public_id' => $order->public_id]);

        return $order->refresh();
    }

    /**
     * An expected delivery beyond the longest time to deliver needs the buyer's own, separate agreement to that day (delivery
     * policy §1). An exchange replaces goods already bought and agreed with the buyer by staff.
     *
     * @return array{late_delivery_accepted_at?: CarbonInterface, late_delivery_limit_days?: int, late_delivery_consent_text?: string}
     *
     * @throws CartNotReadyException
     */
    private function lateConsent(Cart $cart, OrderDraft $draft, CheckoutData $data): array
    {
        $expected = $draft->promisedDate;

        if (! $expected instanceof CarbonInterface || $data->source === OrderSource::Exchange->value || ! $this->lateDelivery->exceeds($expected, now())) {
            return [];
        }

        if ($data->acceptedLateDeliveryDate !== $expected->toDateString()) {
            throw CartNotReadyException::lateDeliveryNotAccepted();
        }

        return ['late_delivery_accepted_at' => now(), 'late_delivery_limit_days' => $this->lateDelivery->limitDays(), 'late_delivery_consent_text' => $this->lateDelivery->consentText($expected, $cart->locale)];
    }

    /**
     * The buyer's express request that a bought service starts before the withdrawal period ends, kept with the words they saw; it
     * counts only when the order holds a service (LEG-03-0095).
     *
     * @return array{service_early_start_accepted_at?: CarbonInterface, service_early_start_consent_text?: string}
     */
    private function serviceEarlyStart(Cart $cart, OrderDraft $draft, CheckoutData $data): array
    {
        $hasService = collect($draft->lines)->contains(static fn (array $line): bool => $line['config']->product->type === ProductType::Service);

        if (! $data->serviceEarlyStartRequested || ! $hasService) {
            return [];
        }

        return ['service_early_start_accepted_at' => now(), 'service_early_start_consent_text' => $this->earlyStartConsent->text($cart->locale)];
    }

    /**
     * Why the first state exists: the customer's own checkout (`order_created`), or staff (exchange) acting for them.
     */
    private function createdReason(CheckoutData $data): string
    {
        $source = OrderSource::tryFrom($data->source) ?? OrderSource::Storefront;

        return ($source->historyActor() === OrderActor::Admin ? OrderTransitionReason::AdminManual : OrderTransitionReason::OrderCreated)->value;
    }

    private function paymentDueAt(CheckoutData $data): CarbonInterface
    {
        return match (true) {
            $data->paymentMethod->isCard() => now()->addMinutes($this->payments->card_reservation_minutes),
            $data->paymentMethod === PaymentMethod::CashOnDelivery => now()->addHours($this->payments->cash_on_delivery_confirmation_hours),
            default => now()->addHours($this->payments->bank_transfer_timeout_hours),
        };
    }
}
