<?php

declare(strict_types=1);

namespace App\Services\Purchasing;

use App\Enums\PurchaseOrderStatus;
use App\Exceptions\Purchasing\PurchasingException;
use App\Services\Audit\AuditLogger;
use App\Services\Audit\StaffActivity;
use App\Services\Localization\ShopClock;
use App\Services\Outbox\Outbox;
use App\Settings\PurchasingSettings;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

/**
 * Purchase orders: prices come from the supplier's price list, totals are exact integers, and the number follows the
 * configured format (purchasing.po_number_format, default PO-{YYYY}-{SEQ4}); the year is the shop's calendar year, like order
 * numbers (ADR 0028).
 */
final readonly class PurchaseOrderService
{
    private const int NUMBER_ATTEMPTS = 3;

    public function __construct(private PurchasingSettings $settings, private ShopClock $clock, private AuditLogger $audit, private Outbox $outbox) {}

    /**
     * @param  array<int, int>  $quantities  material_id => ordered quantity
     * @param  array<int, string>  $lineDates  material_id => expected delivery day (Y-m-d)
     * @return string public id
     */
    public function create(int $supplierId, array $quantities, ?string $expectedDate = null, ?int $actorId = null, array $lineDates = []): string
    {
        if ($quantities === []) {
            throw PurchasingException::emptyOrder();
        }

        foreach ($quantities as $materialId => $quantity) {
            if ($quantity < 1) {
                throw PurchasingException::orderQuantityInvalid($materialId);
            }
        }

        // Two orders created at once can draw the same number; the unique key refuses the second, which then draws again.
        for ($attempt = 1; ; $attempt++) {
            try {
                return $this->createOnce($supplierId, $quantities, $expectedDate, $actorId, $lineDates);
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt >= self::NUMBER_ATTEMPTS) {
                    throw $exception;
                }
            }
        }
    }

    /**
     * @param  array<int, int>  $quantities
     * @param  array<int, string>  $lineDates
     */
    private function createOnce(int $supplierId, array $quantities, ?string $expectedDate, ?int $actorId, array $lineDates): string
    {
        return DB::transaction(function () use ($supplierId, $quantities, $expectedDate, $actorId, $lineDates): string {
            $supplier = DB::table('suppliers')->where('id', $supplierId)->firstOrFail();

            if (! (bool) $supplier->is_active) {
                throw PurchasingException::supplierInactive($supplierId);
            }

            $exponent = (int) DB::table('currencies')->where('code', $supplier->currency_code)->value('exponent');
            $publicId = Str::upper((string) Str::ulid());
            $orderId = DB::table('purchase_orders')->insertGetId([
                'public_id' => $publicId,
                'po_number' => $this->nextNumber(),
                'supplier_id' => $supplierId,
                'status' => PurchaseOrderStatus::Draft->value,
                'currency_code' => $supplier->currency_code,
                'currency_exponent' => $exponent,
                'expected_date' => $expectedDate,
                'created_by_user_id' => $actorId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->writeLines($orderId, $supplier, $quantities, $expectedDate, $lineDates);
            app(StaffActivity::class)->record($actorId, 'purchasing', 'purchase_order_draft_created', 'Draft purchase order created', ['supplier' => $supplierId, 'public_id' => $publicId]);

            return $publicId;
        });
    }

    /**
     * Replaces the lines of a draft at the supplier's current prices, under the order's lock (AT-05).
     *
     * @param  array<int, int>  $quantities  material_id => ordered quantity
     * @param  array<int, string>  $lineDates  material_id => expected delivery day (Y-m-d)
     */
    public function updateDraft(string $publicId, array $quantities, ?string $expectedDate = null, array $lineDates = []): void
    {
        if ($quantities === []) {
            throw PurchasingException::emptyOrder();
        }

        foreach ($quantities as $materialId => $quantity) {
            if ($quantity < 1) {
                throw PurchasingException::orderQuantityInvalid($materialId);
            }
        }

        DB::transaction(function () use ($publicId, $quantities, $expectedDate, $lineDates): void {
            $order = DB::table('purchase_orders')->where('public_id', $publicId)->lockForUpdate()->firstOrFail();

            if ($order->status !== PurchaseOrderStatus::Draft->value) {
                throw PurchasingException::orderNotDraft((string) $order->status);
            }

            $supplier = DB::table('suppliers')->where('id', $order->supplier_id)->firstOrFail();
            $before = $this->quantitiesOf((int) $order->id);
            DB::table('purchase_order_items')->where('purchase_order_id', $order->id)->delete();
            DB::table('purchase_orders')->where('id', $order->id)->update(['expected_date' => $expectedDate, 'version' => DB::raw('version + 1'), 'updated_at' => now()]);
            $this->writeLines((int) $order->id, $supplier, $quantities, $expectedDate, $lineDates);
            $this->audit->record('purchasing', 'purchase_order_draft_changed', 'Draft purchase order changed', ['order' => $order->po_number, 'old' => $before, 'new' => $this->quantitiesOf((int) $order->id), 'expected_date' => $expectedDate]);
        });
    }

    /**
     * @return array<int, int> material_id => ordered quantity
     */
    private function quantitiesOf(int $orderId): array
    {
        return DB::table('purchase_order_items')->where('purchase_order_id', $orderId)->orderBy('line_no')->pluck('ordered_qty', 'material_id')->map(static fn (mixed $quantity): int => (int) $quantity)->all();
    }

    /**
     * Writes the lines at the supplier's prices and the order's totals; runs inside the caller's transaction.
     *
     * @param  array<int, int>  $quantities
     * @param  array<int, string>  $lineDates
     */
    private function writeLines(int $orderId, stdClass $supplier, array $quantities, ?string $expectedDate, array $lineDates): void
    {
        $subtotal = 0;
        $lineNo = 0;

        foreach ($quantities as $materialId => $quantity) {
            $price = DB::table('supplier_materials')->where('supplier_id', $supplier->id)->where('material_id', $materialId)->first();

            if ($price === null) {
                throw PurchasingException::noPrice((int) $supplier->id, $materialId);
            }

            $lineTotal = intdiv($quantity * (int) $price->unit_price_minor * 2 + (int) $price->price_unit_qty, 2 * (int) $price->price_unit_qty);
            DB::table('purchase_order_items')->insert([
                'purchase_order_id' => $orderId, 'line_no' => ++$lineNo, 'material_id' => $materialId, 'ordered_qty' => $quantity,
                'unit_price_minor' => (int) $price->unit_price_minor, 'price_unit_qty' => (int) $price->price_unit_qty, 'line_total_minor' => $lineTotal,
                // The line's own date when given, else the order's, else today plus the supplier's lead time (SAT-09).
                'expected_date' => $lineDates[$materialId] ?? $expectedDate ?? $this->expectedByLeadTime($price->lead_days ?? $supplier->default_lead_days),
            ]);
            $subtotal += $lineTotal;
        }

        DB::table('purchase_orders')->where('id', $orderId)->update(['subtotal_minor' => $subtotal, 'total_minor' => $subtotal]);
    }

    /**
     * Sends the order: the recipient is kept on the record (SAT-11, audit log) and the PDF goes to the supplier's purchasing
     * address through the outbox. A supplier without an address is still marked sent; staff then send the PDF themselves.
     *
     * @return string|null the address the mail goes to
     */
    public function send(string $publicId): ?string
    {
        return DB::transaction(function () use ($publicId): ?string {
            $sent = DB::table('purchase_orders')->where('public_id', $publicId)->where('status', PurchaseOrderStatus::Draft->value)->update(['status' => PurchaseOrderStatus::Sent->value, 'ordered_at' => now(), 'version' => DB::raw('version + 1'), 'updated_at' => now()]);

            if ($sent === 0) {
                // Not a silent no-op: the panel would show "sent" for an order that was already sent, received or cancelled.
                throw PurchasingException::orderNotDraft((string) DB::table('purchase_orders')->where('public_id', $publicId)->value('status'));
            }

            $order = DB::table('purchase_orders as o')->join('suppliers as s', 's.id', '=', 'o.supplier_id')->where('o.public_id', $publicId)->first(['o.po_number', 's.email']);
            $email = is_string($order?->email) && $order->email !== '' ? $order->email : null;
            $this->audit->record('purchasing', 'purchase_order_sent', 'Purchase order sent', ['order' => $order?->po_number, 'recipient' => $email]);

            if ($email !== null) {
                $this->outbox->publish('purchase_order.sent', 'purchase_order:'.$publicId, ['v' => 1, 'purchase_order_public_id' => $publicId]);
            }

            return $email;
        });
    }

    /**
     * Cancels the quantity a partly received order will not get any more (SAT-10); the order closes and, when asked, the
     * rest is ordered again as a new draft.
     *
     * @return string|null public id of the new draft
     */
    public function cancelRemaining(string $publicId, string $reason, bool $reorder = false, ?int $actorId = null): ?string
    {
        return DB::transaction(function () use ($publicId, $reason, $reorder, $actorId): ?string {
            $order = DB::table('purchase_orders')->where('public_id', $publicId)->lockForUpdate()->firstOrFail();
            $open = DB::table('purchase_order_items')->where('purchase_order_id', $order->id)->whereRaw('received_qty + cancelled_qty < ordered_qty')->lockForUpdate()->get();

            if ($order->status !== PurchaseOrderStatus::PartiallyReceived->value || $open->isEmpty()) {
                throw PurchasingException::nothingToCancel();
            }

            $rest = [];

            foreach ($open as $line) {
                $quantity = (int) $line->ordered_qty - (int) $line->received_qty - (int) $line->cancelled_qty;
                $rest[(int) $line->material_id] = ($rest[(int) $line->material_id] ?? 0) + $quantity;
                DB::table('purchase_order_items')->where('id', $line->id)->update(['cancelled_qty' => (int) $line->cancelled_qty + $quantity]);
            }

            DB::table('purchase_orders')->where('id', $order->id)->update(['status' => PurchaseOrderStatus::Received->value, 'version' => DB::raw('version + 1'), 'updated_at' => now()]);
            $this->audit->record('purchasing', 'purchase_order_rest_cancelled', 'Open purchase quantity cancelled', ['order' => $order->po_number, 'reason' => $reason, 'quantities' => $rest]);

            return $reorder ? $this->create((int) $order->supplier_id, $rest, null, $actorId) : null;
        });
    }

    private function expectedByLeadTime(mixed $leadDays): ?string
    {
        return $leadDays === null ? null : $this->clock->now()->addDays((int) $leadDays)->toDateString();
    }

    /**
     * A draft is cancelled freely; a sent order only while no goods were received against it (SAT-10: the rest of a partly
     * received order is never edited, a new order is opened for it).
     *
     * @return bool false when the order is already received, partly received or cancelled
     */
    public function cancel(string $publicId): bool
    {
        return DB::table('purchase_orders')->where('public_id', $publicId)
            ->where(static fn ($query) => $query->where('status', PurchaseOrderStatus::Draft->value)->orWhere(static fn ($sent) => $sent->where('status', PurchaseOrderStatus::Sent->value)
                ->whereNotExists(static fn ($lines) => $lines->select(DB::raw(1))->from('purchase_order_items')->whereColumn('purchase_order_items.purchase_order_id', 'purchase_orders.id')->where('received_qty', '>', 0))))
            ->update(['status' => PurchaseOrderStatus::Cancelled->value, 'version' => DB::raw('version + 1'), 'updated_at' => now()]) === 1;
    }

    private function nextNumber(): string
    {
        if (! str_contains($this->settings->po_number_format, '{SEQ4}')) {
            throw PurchasingException::numberFormatWithoutSequence($this->settings->po_number_format);
        }

        $shopYear = $this->clock->now()->startOfYear();
        $year = $shopYear->format('Y');
        $sequence = DB::table('purchase_orders')
            ->where('created_at', '>=', $shopYear->utc()->toDateTimeString())
            ->where('created_at', '<', $shopYear->addYear()->utc()->toDateTimeString())
            ->count() + 1;

        do {
            $number = strtr($this->settings->po_number_format, ['{YYYY}' => $year, '{SEQ4}' => str_pad((string) $sequence, 4, '0', STR_PAD_LEFT)]);
            $sequence++;
        } while (DB::table('purchase_orders')->where('po_number', $number)->exists());

        return $number;
    }
}
