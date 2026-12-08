<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $source
 * @property string $public_id
 * @property string $order_number
 * @property int|null $cart_id
 * @property string|null $customer_note
 * @property int|null $fx_rate_id
 * @property int|null $user_id
 * @property int|null $exchange_of_order_id
 * @property int $zone_id
 * @property string $locale
 * @property OrderStatus $status
 * @property int $version
 * @property string $currency_code
 * @property int $currency_exponent
 * @property bool $prices_include_tax
 * @property int $subtotal_minor
 * @property int $discount_minor
 * @property int $shipping_gross_minor
 * @property int $shipping_discount_minor
 * @property int $shipping_net_minor
 * @property int $tax_minor
 * @property int $total_minor
 * @property PaymentMethod $payment_method
 * @property Carbon|null $payment_due_at
 * @property Carbon|null $placed_at
 * @property string|null $import_charges_payer
 * @property Carbon|null $late_delivery_accepted_at
 * @property int|null $late_delivery_limit_days
 * @property string|null $late_delivery_consent_text
 * @property Carbon|null $service_early_start_accepted_at
 * @property string|null $service_early_start_consent_text
 * @property Carbon|null $cannot_fulfil_notified_at
 * @property Carbon|null $created_at
 */
#[Fillable(['order_number', 'source', 'cart_id', 'user_id', 'exchange_of_order_id', 'zone_id', 'locale', 'status', 'version', 'currency_code', 'currency_exponent', 'fx_rate_id', 'fx_rate_numerator', 'fx_rate_denominator', 'fx_rate_source', 'fx_rate_kind', 'fx_rate_date', 'fx_margin_basis_points', 'pricing_policy_version', 'tax_mode', 'prices_include_tax', 'subtotal_minor', 'discount_minor', 'shipping_gross_minor', 'shipping_discount_minor', 'shipping_net_minor', 'cash_on_delivery_fee_minor', 'tax_minor', 'total_minor', 'payment_method', 'payment_due_at', 'carrier_code', 'shipping_service_code', 'promised_delivery_date', 'customer_note', 'placed_at', 'cancelled_at', 'completed_at', 'anonymized_at', 'requested_delivery_date', 'import_charges_payer', 'late_delivery_accepted_at', 'late_delivery_limit_days', 'late_delivery_consent_text', 'service_early_start_accepted_at', 'service_early_start_consent_text', 'cannot_fulfil_notified_at'])]
final class Order extends Model
{
    use HasPublicId;

    /**
     * The column `withDeliveryReceiptFlag()` adds; a list reads it instead of asking once per row.
     */
    public const string DELIVERY_RECEIPT_FLAG = 'has_delivery_receipt';

    /**
     * Adds whether a delivery confirmation exists for each order, inside the list query (AC-PERF-05).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withDeliveryReceiptFlag(Builder $query): void
    {
        $query->addSelect('orders.*')->selectRaw('exists (select 1 from delivery_confirmations where delivery_confirmations.order_id = orders.id) as '.self::DELIVERY_RECEIPT_FLAG);
    }

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'prices_include_tax' => 'boolean',
            'payment_due_at' => 'datetime',
            'placed_at' => 'datetime',
            'late_delivery_accepted_at' => 'datetime',
            'service_early_start_accepted_at' => 'datetime',
            'cannot_fulfil_notified_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->chaperone();
    }

    /**
     * Staff notes; only `internal` ones are kept from the customer (SPR-31).
     *
     * @return HasMany<OrderNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(OrderNote::class);
    }

    /**
     * Cash that has been collected on delivery (a succeeded cash-on-delivery payment attempt).
     *
     * @return HasMany<PaymentAttempt, $this>
     */
    public function cashCollections(): HasMany
    {
        return $this->hasMany(PaymentAttempt::class)->where('provider', 'cash_on_delivery')->where('status', 'succeeded');
    }

    /**
     * @return HasMany<CashOnDeliveryRefusal, $this>
     */
    public function cashRefusals(): HasMany
    {
        return $this->hasMany(CashOnDeliveryRefusal::class);
    }

    public static function findByNumber(string $orderNumber): ?self
    {
        return self::query()->where('order_number', $orderNumber)->first();
    }

    public static function findByPublicId(string $publicId): ?self
    {
        return self::query()->where('public_id', $publicId)->first();
    }
}
