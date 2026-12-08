<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Services\Inventory\MaterialQuantity;
use App\Services\Localization\MoneyFormatter;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * A finding in words: what it is about, named by a number or name people know (never a row id), and its figures in the unit
 * they are counted in (DF-02, DF-03). Read only.
 */
final class FindingPresentation
{
    private const array MONEY = ['cod_not_collected', 'balance_payment_requested', 'balance_refund_pending', 'subtotal_vs_lines', 'discount_vs_lines', 'tax_vs_lines_and_shipping', 'line_tax_vs_components'];

    private const array MATERIAL = ['expired_but_holding', 'received_vs_receipts', 'open_for_cancelled_order', 'on_hand_vs_ledger', 'reserved_vs_ledger', 'reserved_vs_open_reservations', 'lot_vs_ledger', 'lots_over_on_hand'];

    private const array UNITS = ['shipped_over_ordered' => 'pieces', 'returned_over_ordered' => 'pieces', 'stale_rate_used' => 'hours', 'unpublished' => 'attempts', 'unhandled' => 'attempts', 'invoice_deadline_passed' => 'days'];

    /** @var array<string, array{label: string, target: string|null, key: string|null, material_id: int|null, currency: string|null}> */
    private array $subjects = [];

    public function __construct(private readonly MoneyFormatter $money) {}

    /**
     * @return array{label: string, target: string|null, key: string|null, material_id: int|null, currency: string|null}
     */
    public function subject(string $subjectKey): array
    {
        return $this->subjects[$subjectKey] ??= $this->read($subjectKey);
    }

    public function value(?int $value, string $detail, string $subjectKey): ?string
    {
        if ($value === null) {
            return null;
        }

        $subject = $this->subject($subjectKey);

        if (in_array($detail, self::MONEY, true) && $subject['currency'] !== null) {
            return $this->money->formatMinor($value, $subject['currency'], app()->getLocale());
        }

        if (in_array($detail, self::MATERIAL, true) && $subject['material_id'] !== null) {
            $unit = DB::table('materials')->where('id', $subject['material_id'])->value('unit');

            return is_string($unit) ? MaterialQuantity::format($value, $unit) : (string) $value;
        }

        return isset(self::UNITS[$detail]) ? (string) __('order_ops.findings_view.units.'.self::UNITS[$detail], ['count' => $value]) : (string) $value;
    }

    /**
     * Expected minus found, in the same unit; null while one of them is unknown.
     */
    public function difference(?int $expected, ?int $actual, string $detail, string $subjectKey): ?string
    {
        return $expected === null || $actual === null ? null : $this->value($actual - $expected, $detail, $subjectKey);
    }

    /**
     * @return array{label: string, target: string|null, key: string|null, material_id: int|null, currency: string|null}
     */
    private function read(string $subjectKey): array
    {
        [$type, $id] = array_pad(explode(':', $subjectKey, 2), 2, '');
        $found = match ($type) {
            'order' => $this->order(DB::table('orders')->where('public_id', $id)),
            'order_item' => $this->order(DB::table('orders')->whereIn('id', DB::table('order_items')->where('id', (int) $id)->select('order_id'))),
            'reservation' => $this->reservation((int) $id),
            'material' => $this->material((int) $id),
            'material_shortage' => $this->shortage((int) $id),
            'purchase_order_item' => $this->purchaseLine((int) $id),
            'year' => ['label' => $this->word('year', $id), 'target' => 'holiday'],
            default => ['label' => $this->word(trans()->has('order_ops.findings_view.subjects.'.$type) ? $type : 'other', '')],
        };

        return $found + ['label' => $this->word($type === '' ? 'other' : 'missing', ''), 'target' => null, 'key' => null, 'material_id' => null, 'currency' => null];
    }

    private function word(string $type, string $name): string
    {
        return trim((string) __('order_ops.findings_view.subjects.'.$type, ['name' => $name]));
    }

    /**
     * @return array{label?: string, target?: string, key?: string, currency?: string}
     */
    private function order(Builder $query): array
    {
        $order = $query->first(['public_id', 'order_number', 'currency_code']);

        return $order instanceof stdClass ? ['label' => $this->word('order', (string) $order->order_number), 'target' => 'order', 'key' => (string) $order->public_id, 'currency' => (string) $order->currency_code] : [];
    }

    /**
     * @return array<string, mixed>
     */
    private function reservation(int $id): array
    {
        $row = DB::table('inventory_reservations as r')->join('inventory_levels as l', 'l.id', '=', 'r.inventory_level_id')->where('r.id', $id)->first(['r.order_id', 'l.material_id']);

        if (! $row instanceof stdClass) {
            return [];
        }

        return $this->order(DB::table('orders')->where('id', $row->order_id)) + $this->material((int) $row->material_id);
    }

    /**
     * @return array{label?: string, target?: string, key?: string, material_id?: int}
     */
    private function material(int $id): array
    {
        $name = DB::table('materials')->where('id', $id)->value('name');

        return is_string($name) ? ['label' => $this->word('material', $name), 'target' => 'material', 'key' => (string) $id, 'material_id' => $id] : [];
    }

    /**
     * @return array<string, mixed>
     */
    private function shortage(int $id): array
    {
        $row = DB::table('material_shortages')->where('id', $id)->first(['order_id', 'material_id']);

        if (! $row instanceof stdClass) {
            return [];
        }

        return ['material_id' => (int) $row->material_id] + $this->order(DB::table('orders')->where('id', $row->order_id));
    }

    /**
     * @return array<string, mixed>
     */
    private function purchaseLine(int $id): array
    {
        $row = DB::table('purchase_order_items as i')->join('purchase_orders as p', 'p.id', '=', 'i.purchase_order_id')->where('i.id', $id)->first(['p.public_id', 'p.po_number', 'i.material_id']);

        return $row instanceof stdClass ? ['label' => $this->word('purchase', (string) $row->po_number), 'target' => 'purchase', 'key' => (string) $row->public_id, 'material_id' => (int) $row->material_id] : [];
    }
}
