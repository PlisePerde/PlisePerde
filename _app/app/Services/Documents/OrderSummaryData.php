<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Models\Order;
use App\Services\Identity\PhoneDisplay;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ShopClock;
use App\Services\Localization\SizeFormatter;
use App\Services\Orders\LineOptions;
use App\ValueObjects\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;
use stdClass;

/**
 * The data of the order summary (proforma / order confirmation, DOK-26): every block of documents.md §2 a priced customer
 * document carries, read from the order snapshot only (DOK-13), amounts from `*_minor` (DOK-14) and VAT by the rate the
 * stored tax rows carry, never a rate written in the template.
 */
final readonly class OrderSummaryData
{
    private const string SUCCEEDED = 'succeeded';

    public function __construct(private MoneyFormatter $formatter, private SizeFormatter $sizes, private LineOptions $options, private ShopClock $clock, private RecipientAddress $recipients, private ShipmentBlock $shipments, private PhoneDisplay $phones) {}

    /**
     * @return array<string, mixed>
     */
    public function for(Order $order, string $locale): array
    {
        $money = fn (int $minor): string => $this->formatter->format(Money::ofMinor($minor, $order->currency_code, (int) $order->currency_exponent), $locale, exact: true);
        $contact = DB::table('order_contacts')->where('order_id', $order->id)->first();
        $items = DB::table('order_items')->where('order_id', $order->id)->orderBy('line_no')->get();

        return [
            'number' => $order->order_number,
            'date' => $order->created_at === null ? '' : $this->clock->longDate($order->created_at, $locale),
            'status' => (string) __('order_statuses.'.$order->status->value, [], $locale),
            'payment' => (string) __('legal_copy.payment.'.$order->payment_method->value, [], $locale),
            'prices_include_tax' => $order->prices_include_tax,
            'installments' => $this->installments($order, $locale),
            'note' => $order->getAttribute('customer_note'),
            'customer' => $contact === null ? null : [
                'name' => trim($contact->first_name.' '.$contact->last_name),
                'phone' => $this->phones->format($contact->phone === null ? null : (string) $contact->phone) ?: null,
                'email' => $contact->email,
                'address' => $this->addressLine($order->id, $locale),
            ],
            'items' => $items->map(fn (stdClass $item): array => $this->line($item, $order, $locale, $money))->all(),
            'totals' => $this->totals($order, $locale, $money),
            'shipments' => $this->shipments->for($order->id, $locale),
        ];
    }

    /**
     * One table row whose figures agree with each other (TD-131): a VAT-inclusive order prints the gross unit price and gross line
     * total the customer saw on the site, any other order the net ones; the VAT is the block below the table either way.
     *
     * @param  \Closure(int): string  $money
     * @return array{no: int, name: string, options: list<string>, size: string|null, quantity: int, unit_price: string, discount: string|null, total: string}
     */
    private function line(stdClass $item, Order $order, string $locale, \Closure $money): array
    {
        $quantity = max(1, (int) $item->quantity);
        $gross = $order->prices_include_tax;
        $net = (int) $item->net_minor;
        $discount = (int) $item->discount_minor;
        $total = $gross ? (int) $item->total_minor : $net;
        // Discount in the same basis as the line total: the net discount scaled by the line's gross over net.
        $shownDiscount = $gross && $net > 0 ? intdiv($discount * (int) $item->total_minor * 2 + $net, 2 * $net) : $discount;
        $beforeDiscount = $total + $shownDiscount;

        return [
            'no' => (int) $item->line_no,
            'name' => (string) $item->product_title_snapshot,
            'options' => $this->options->labels($item),
            'size' => $item->width_mm === null ? null : $this->sizes->documentSize((int) $item->width_mm, (int) $item->height_mm, $locale),
            'quantity' => (int) $item->quantity,
            'unit_price' => $money(intdiv($beforeDiscount * 2 + $quantity, 2 * $quantity)),
            'discount' => $shownDiscount === 0 ? null : $money(-$shownDiscount),
            'total' => $money($total),
        ];
    }

    private function installments(Order $order, string $locale): ?string
    {
        if (! $order->payment_method->isCard()) {
            return null;
        }

        $count = (int) DB::table('payment_attempts')->where('order_id', $order->id)->where('status', self::SUCCEEDED)->orderByDesc('id')->value('installment_count');

        return $count > 1 ? (string) __('documents_blocks.order.installment_count', ['count' => $count], $locale) : (string) __('documents_blocks.order.single_payment', [], $locale);
    }

    private function addressLine(int $orderId, string $locale): ?string
    {
        $recipient = $this->recipients->for($orderId, $locale);

        return $recipient === null ? null : implode(', ', $recipient['lines']);
    }

    /**
     * Subtotal, discount, shipping, VAT base, VAT per rate and grand total (documents.md §2 "Tutar dökümü").
     *
     * @param  \Closure(int): string  $money
     * @return array{subtotal: string, discount: string|null, shipping: string, tax_base: string, vat: list<array{rate: string, amount: string}>, total: string}
     */
    private function totals(Order $order, string $locale, \Closure $money): array
    {
        $taxRows = DB::table('order_item_tax_lines')->where('order_id', $order->id)->get(['rate_numerator', 'rate_denominator', 'taxable_minor', 'tax_minor'])
            ->concat(DB::table('order_shipping_tax_lines')->where('order_id', $order->id)->get(['rate_numerator', 'rate_denominator', 'taxable_minor', 'tax_minor']));
        $vat = [];

        foreach ($taxRows->groupBy(static fn (stdClass $line): string => $line->rate_numerator.'/'.$line->rate_denominator) as $group) {
            $first = $group->firstOrFail();
            $percent = (int) $first->rate_numerator * 100 / max(1, (int) $first->rate_denominator);
            $vat[] = [
                'rate' => (string) Number::percentage($percent, maxPrecision: 2, locale: $locale),
                'amount' => $money((int) $group->sum('tax_minor')),
            ];
        }

        return [
            'subtotal' => $money($order->subtotal_minor),
            'discount' => $order->discount_minor === 0 ? null : $money(-$order->discount_minor),
            'shipping' => $money($order->shipping_net_minor),
            'tax_base' => $money((int) $taxRows->sum('taxable_minor')),
            'vat' => $vat,
            'total' => $money($order->total_minor),
        ];
    }
}
