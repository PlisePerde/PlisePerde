<?php

declare(strict_types=1);

namespace App\Services\Measurement;

use App\Data\Measurement\ThreePointSizes;
use App\Enums\AppointmentStatus;
use App\Exceptions\Services\MeasurementException;
use App\Models\Appointment;
use App\Models\Order;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Invoicing\InvoiceIssuer;
use App\Services\Services\AppointmentLifecycle;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The installation team ends an on-site measurement visit by entering the sizes it measured for every made-to-measure line (Q-48). The team's
 * size is final: each line is priced again at once, the order totals follow and the visit closes in the same transaction, so the order is
 * ready for production without a second approval step. A price difference is written to the audit log and told to the customer; staff
 * settle it with the usual payment tools. Entering the sizes twice for one visit changes nothing the second time.
 */
final readonly class MeasurementRecording
{
    public const string AUDIT_EVENT = 'recorded';

    public function __construct(
        private AppointmentLifecycle $lifecycle,
        private MeasurementRepricer $repricer,
        private MeasurementLineApplier $applier,
        private InvoiceIssuer $invoices,
        private MeasurementUpdateNotifier $notifier,
        private AuditLogger $audit,
    ) {}

    /**
     * @param  array<int, array{width_mm: int, height_mm: int}>  $sizes  order_item_id => measured size in mm (every made-to-measure line of the order)
     * @param  array<int, ThreePointSizes>  $points  order_item_id => the optional three point measurement behind the size
     * @return bool whether the sizes were applied now (false: this visit was recorded before)
     *
     * @throws MeasurementException
     */
    public function record(Appointment $appointment, int $userId, array $sizes, array $points = []): bool
    {
        if ($appointment->kind !== 'measurement' || $appointment->order_id === null) {
            throw MeasurementException::notMeasurementVisit();
        }

        if ($appointment->status === AppointmentStatus::Completed->value) {
            return false;
        }

        if ($appointment->status !== AppointmentStatus::InProgress->value) {
            throw MeasurementException::notInProgress();
        }

        $lines = [];

        foreach (DB::table('order_items')->where('order_id', $appointment->order_id)->where('item_kind', 'made_to_measure')->orderBy('line_no')->get(['id', 'width_mm', 'height_mm']) as $row) {
            $lines[(int) $row->id] = ['width_mm' => (int) $row->width_mm, 'height_mm' => (int) $row->height_mm];
        }

        if ($lines === []) {
            throw MeasurementException::notMeasurementVisit();
        }

        foreach (array_keys($sizes) as $itemId) {
            if (! isset($lines[$itemId])) {
                throw MeasurementException::unknownLine($itemId);
            }
        }

        foreach (array_keys($lines) as $itemId) {
            $width = (int) ($sizes[$itemId]['width_mm'] ?? 0);
            $height = (int) ($sizes[$itemId]['height_mm'] ?? 0);
            if ($width <= 0 || $height <= 0) {
                throw MeasurementException::sizeMissing($itemId);
            }

            if (isset($points[$itemId])) {
                $this->assertPoints($points[$itemId], $width, $height, $itemId);
            }
        }

        [$order, $mailLines, $delta] = $this->save($appointment, $userId, $sizes, $lines, $points);

        $this->afterCommit($order, $appointment, $mailLines, $delta);

        return true;
    }

    /**
     * @throws MeasurementException
     */
    private function assertPoints(ThreePointSizes $points, int $widthMm, int $heightMm, int $itemId): void
    {
        if ($points->isIncomplete() || ! $points->isPositive()) {
            throw MeasurementException::pointsIncomplete($itemId);
        }

        if (! $points->agreesWith($widthMm, $heightMm)) {
            throw MeasurementException::pointsDisagree($itemId);
        }
    }

    /**
     * @param  array<int, array{width_mm: int, height_mm: int}>  $sizes
     * @param  array<int, array{width_mm: int, height_mm: int}>  $lines  order_item_id => the customer's own size
     * @param  array<int, ThreePointSizes>  $points
     * @return array{0: Order, 1: list<array{name: string, from: string, to: string}>, 2: array{total: int, tax: int}}
     */
    private function save(Appointment $appointment, int $userId, array $sizes, array $lines, array $points): array
    {
        return DB::transaction(function () use ($appointment, $userId, $sizes, $lines, $points): array {
            $order = Order::query()->lockForUpdate()->findOrFail($appointment->order_id);
            $mailLines = [];
            $changes = [];
            $delta = ['subtotal' => 0, 'discount' => 0, 'tax' => 0, 'total' => 0];

            foreach ($lines as $itemId => $customer) {
                $line = $this->repricer->price($order, $itemId, (int) $sizes[$itemId]['width_mm'], (int) $sizes[$itemId]['height_mm']);
                $this->applier->apply($order, $appointment->id, $line);
                $delta['subtotal'] += $line->subtotalMinor - $line->oldSubtotalMinor;
                $delta['discount'] += $line->discountMinor - $line->oldDiscountMinor;
                $delta['tax'] += $line->deltaTaxMinor();
                $delta['total'] += $line->deltaTotalMinor();
                $changes[$itemId] = ['from' => $customer['width_mm'].'x'.$customer['height_mm'], 'to' => $line->widthMm.'x'.$line->heightMm, 'old_total_minor' => $line->oldTotalMinor, 'new_total_minor' => $line->totalMinor];
                $mailLines[] = ['name' => (string) DB::table('order_items')->where('id', $itemId)->value('product_title_snapshot'), 'from' => $customer['width_mm'].' × '.$customer['height_mm'].' mm', 'to' => $line->widthMm.' × '.$line->heightMm.' mm'];
            }

            DB::table('orders')->where('id', $order->id)->incrementEach(
                ['subtotal_minor' => $delta['subtotal'], 'discount_minor' => $delta['discount'], 'tax_minor' => $delta['tax'], 'total_minor' => $delta['total'], 'version' => 1],
                ['updated_at' => now()],
            );
            $order = $order->refresh();

            $this->audit->record('measurement', self::AUDIT_EVENT, 'Team measurement applied to the order', [
                'appointment' => $appointment->public_id, 'order' => $order->public_id, 'difference_minor' => $delta['total'],
                'lines' => $changes,
                'points' => array_map(static fn (ThreePointSizes $measured): array => ['width' => $measured->width, 'height' => $measured->height], $points),
            ], $order, User::query()->find($userId));

            $this->lifecycle->transition($appointment, AppointmentStatus::Completed->value, 'team', $userId);

            return [$order, $mailLines, ['total' => $delta['total'], 'tax' => $delta['tax']]];
        });
    }

    /**
     * Everything that talks to the outside runs after the sizes are saved; a failure is reported and never undoes them.
     *
     * @param  list<array{name: string, from: string, to: string}>  $mailLines
     * @param  array{total: int, tax: int}  $delta
     */
    private function afterCommit(Order $order, Appointment $appointment, array $mailLines, array $delta): void
    {
        try {
            $this->invoices->adjustForMeasurement($order, (string) $appointment->public_id, $delta['total'], $delta['tax']);
        } catch (Throwable $exception) {
            report($exception);
            $this->audit->record('measurement', 'invoice_adjustment_failed', 'The invoice difference of a team measurement failed', ['appointment' => $appointment->public_id, 'error' => class_basename($exception)], $order);
        }

        $this->notifier->notify($order, $mailLines, $delta['total']);
    }
}
