<?php

declare(strict_types=1);

namespace App\Services\Measurement;

use App\Data\Measurement\RepricedLine;
use App\Data\Pricing\OptionLine;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Exceptions\Services\MeasurementException;
use App\Models\CartItem;
use App\Models\FxRate;
use App\Models\Order;
use App\Models\Zone;
use App\Services\Cart\CartPricer;
use App\Services\Pricing\MoneyRounding;
use Illuminate\Support\Facades\DB;

/**
 * Prices one order line again at the size the team measured, through the same path the checkout used (CartPricer, so PricingService, the size
 * limits, the matrix and area rules, the group discount, the line's own VAT and the order's own exchange rate all apply). The line's
 * discount keeps its amount (capped by the new subtotal); VAT is worked out on what remains, as at checkout. Nothing is written here.
 */
final readonly class MeasurementRepricer
{
    public function __construct(private CartPricer $pricer, private MoneyRounding $rounding) {}

    /**
     * @throws MeasurementException the size is outside the product's limits, or the line's cart source is gone
     */
    public function price(Order $order, int $orderItemId, int $widthMm, int $heightMm): RepricedLine
    {
        $item = DB::table('order_items')->where('order_id', $order->id)->where('id', $orderItemId)->where('item_kind', 'made_to_measure')->first();

        if ($item === null) {
            throw MeasurementException::unknownLine($orderItemId);
        }

        $source = CartItem::query()->where('cart_id', $order->cart_id)->where('configuration_hash', $item->configuration_hash)->first();

        if (! $source instanceof CartItem) {
            throw MeasurementException::cannotReprice($orderItemId);
        }

        $measured = $source->replicate();
        $measured->width_mm = $widthMm;
        $measured->height_mm = $heightMm;
        $rate = $order->fx_rate_id === null ? null : FxRate::query()->whereKey($order->fx_rate_id)->first();

        try {
            // Spec 062, KK-05: the line keeps the way it was priced, whatever the setting says today.
            $snapshot = (array) json_decode((string) $item->price_breakdown_snapshot, true);
            $line = $this->pricer->price($measured, Zone::query()->findOrFail($order->zone_id), $rate, ($snapshot['entered_unit_minor'] ?? null) !== null);
        } catch (InvalidConfigurationException) {
            throw MeasurementException::outOfLimits($orderItemId);
        }

        $quote = $line['quote'];
        $discount = min((int) $item->discount_minor, $quote->lineNetMinor);
        $net = $quote->lineNetMinor - $discount;
        $tax = $discount > 0 ? $this->rounding->ratio(bcmul((string) $net, (string) $quote->tax->rateNumerator, 0), $quote->tax->rateDenominator) : $quote->lineTaxMinor;

        return new RepricedLine(
            $orderItemId, $widthMm, $heightMm, (int) ($line['breakdown']->billableAreaMm2 ?? $widthMm * $heightMm), $quote->unitNetMinor, $quote->lineNetMinor, $discount, $net, $tax, $net + $tax,
            (int) $item->total_minor, (int) $item->tax_minor, (int) $item->line_subtotal_minor, (int) $item->discount_minor,
            $quote->tax->rateNumerator, $quote->tax->rateDenominator, $quote->tax->taxCode,
            ['breakdown' => $line['breakdown']->toArray(), 'options' => array_map(static fn (OptionLine $option): array => $option->toArray(), $line['breakdown']->optionLines)],
            $line['config'],
        );
    }
}
