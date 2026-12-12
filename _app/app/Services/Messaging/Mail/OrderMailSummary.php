<?php

declare(strict_types=1);

namespace App\Services\Messaging\Mail;

use App\Models\Order;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\SizeFormatter;
use App\Services\Orders\OrderTotalRows;
use App\ValueObjects\Money;
use Illuminate\Support\Facades\DB;

/**
 * The order summary block of an order e-mail, from the figures frozen on the order (notifications.md §6): lines,
 * subtotal, discount, shipping, tax and total. Nothing is priced again.
 */
final readonly class OrderMailSummary
{
    public function __construct(private MoneyFormatter $money, private SizeFormatter $sizes, private OrderTotalRows $rows) {}

    /**
     * @return array{lines: list<array{name: string, size: string|null, quantity: int, total: string}>, totals: list<array{label: string, amount: string, strong: bool}>}
     */
    public function of(Order $order): array
    {
        $format = fn (int $minor): string => $this->money->format(Money::ofMinor($minor, $order->currency_code, (int) $order->currency_exponent), $order->locale);

        $lines = array_values(DB::table('order_items')->where('order_id', $order->id)->orderBy('line_no')->get()->map(fn (object $item): array => [
            'name' => (string) $item->product_title_snapshot,
            'size' => $item->width_mm === null ? null : $this->sizes->centimetreSize((int) $item->width_mm, (int) $item->height_mm, $order->locale),
            'quantity' => (int) $item->quantity,
            'total' => $format((int) $item->total_minor),
        ])->all());

        $totals = array_map(fn (array $row): array => [
            'label' => (string) __('order_page.summary.totals.'.$row['key'], [], $order->locale),
            'amount' => $format($row['minor']),
            'strong' => $row['key'] === 'total',
        ], $this->rows->for($order));

        return ['lines' => $lines, 'totals' => $totals];
    }
}
