<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Enums\InventoryMovementReason;
use App\Exceptions\Inventory\InsufficientStockException;
use App\Exceptions\Inventory\StockCountException;
use App\Models\Material;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

/**
 * A stock count session (STK-35): start, enter counted quantities, preview the differences, approve. Approval writes one
 * `count_adjustment` per difference in one transaction and refuses a count below the reserved quantity, naming the
 * affected orders (STK-36). A line counts one lot, or without a lot the whole untracked stock (for a lot-tracked material:
 * its unlotted stock). Each line keeps who counted it last; a count with a large difference is approved by somebody who counted
 * none of its lines (CountVariance, ADR 0321).
 */
final readonly class StockCountService
{
    public function __construct(private InventoryLedger $ledger, private ReservedOrders $reservedOrders, private CountVariance $variance) {}

    public function start(?string $note, ?int $actorId): string
    {
        $publicId = Str::upper((string) Str::ulid());
        DB::table('stock_count_sessions')->insert(['public_id' => $publicId, 'status' => 'open', 'note' => $note, 'started_by_user_id' => $actorId, 'created_at' => now(), 'updated_at' => now()]);

        return $publicId;
    }

    /**
     * Adds a line, or replaces the counted quantity of the same material and lot.
     */
    public function count(string $publicId, int $materialId, ?int $lotId, int $quantity, ?int $actorId = null): void
    {
        if ($quantity < 0 || $quantity > config()->integer('inventory.max_quantity')
            || ($lotId !== null && ! DB::table('material_lots')->where('id', $lotId)->where('material_id', $materialId)->exists())) {
            throw StockCountException::invalidLine();
        }

        DB::transaction(function () use ($publicId, $materialId, $lotId, $quantity, $actorId): void {
            $session = $this->openSession($publicId);
            DB::table('stock_count_lines')->updateOrInsert(
                ['stock_count_session_id' => $session->id, 'line_key' => $materialId.':'.($lotId ?? 'none')],
                ['material_id' => $materialId, 'material_lot_id' => $lotId, 'counted_qty' => $quantity, 'counted_by_user_id' => $actorId, 'counted_at' => now(), 'created_at' => now(), 'updated_at' => now()],
            );
        });
    }

    /**
     * Several counted materials at once, without lots: all of them or none.
     *
     * @param  array<int, int>  $quantities  material id => counted quantity
     */
    public function countMany(string $publicId, array $quantities, ?int $actorId = null): void
    {
        DB::transaction(function () use ($publicId, $quantities, $actorId): void {
            foreach ($quantities as $materialId => $quantity) {
                $this->count($publicId, $materialId, null, $quantity, $actorId);
            }
        });
    }

    public function remove(string $publicId, int $lineId): void
    {
        DB::transaction(function () use ($publicId, $lineId): void {
            $session = $this->openSession($publicId);
            DB::table('stock_count_lines')->where('stock_count_session_id', $session->id)->where('id', $lineId)->delete();
        });
    }

    /**
     * @return array{lines: int, differences: int, large: int}
     */
    public function summary(int $sessionId): array
    {
        $lines = $this->preview($sessionId);

        return ['lines' => count($lines), 'differences' => count(array_filter($lines, static fn (array $line): bool => $line['difference'] !== 0)),
            'large' => count(array_filter($lines, static fn (array $line): bool => $line['large']))];
    }

    /**
     * The lines with the stock the books hold (for an approved session: the stock held at approval) and the difference.
     *
     * @return list<array{line_id: int, material_id: int, code: string, name: string, unit: string, lot_code: string|null, counted: int, expected: int, difference: int, below_reserved: bool, large: bool, counter: string|null, counted_at: string|null}>
     */
    public function preview(int $sessionId): array
    {
        $rows = DB::table('stock_count_lines as c')->join('materials as m', 'm.id', '=', 'c.material_id')->leftJoin('material_lots as t', 't.id', '=', 'c.material_lot_id')
            ->leftJoin('users as u', 'u.id', '=', 'c.counted_by_user_id')
            ->where('c.stock_count_session_id', $sessionId)->orderBy('m.code_key')->orderBy('c.id')
            ->get(['c.id', 'c.material_id', 'c.material_lot_id', 'c.counted_qty', 'c.expected_qty_at_approval', 'c.counted_at', 'm.code_key', 'm.name', 'm.unit', 't.lot_code', 'u.name as counter']);
        $result = [];
        $after = [];

        foreach ($rows as $row) {
            $expected = $row->expected_qty_at_approval !== null ? (int) $row->expected_qty_at_approval : $this->booked((int) $row->material_id, $row->material_lot_id === null ? null : (int) $row->material_lot_id);
            $difference = (int) $row->counted_qty - $expected;
            $after[(int) $row->material_id] = ($after[(int) $row->material_id] ?? 0) + $difference;
            $result[] = ['line_id' => (int) $row->id, 'material_id' => (int) $row->material_id, 'code' => (string) $row->code_key, 'name' => (string) $row->name, 'unit' => (string) $row->unit,
                'lot_code' => $row->lot_code === null ? null : (string) $row->lot_code, 'counted' => (int) $row->counted_qty, 'expected' => $expected, 'difference' => $difference, 'below_reserved' => false,
                'large' => $this->variance->isLarge($expected, $difference), 'counter' => $row->counter === null ? null : (string) $row->counter, 'counted_at' => $row->counted_at === null ? null : (string) $row->counted_at];
        }

        return array_map(function (array $line) use ($after): array {
            $level = DB::table('inventory_levels')->where('material_id', $line['material_id'])->first(['on_hand_qty', 'reserved_qty']);
            $line['below_reserved'] = (int) ($level->on_hand_qty ?? 0) + $after[$line['material_id']] < (int) ($level->reserved_qty ?? 0);

            return $line;
        }, $result);
    }

    /**
     * @return int adjustments written
     *
     * @throws StockCountException
     */
    public function approve(string $publicId, ?int $actorId): int
    {
        return DB::transaction(function () use ($publicId, $actorId): int {
            $session = $this->openSession($publicId);
            $lines = DB::table('stock_count_lines')->where('stock_count_session_id', $session->id)->orderBy('material_id')->orderBy('id')->get();

            if ($lines->isEmpty()) {
                throw StockCountException::empty();
            }

            $this->ledger->lockForChange([], array_values(array_map(intval(...), $lines->pluck('material_id')->all())));
            $differences = [];
            $large = 0;

            // The difference is taken against today's books, so a movement booked after the count would be undone by it: that
            // line has to be counted again.
            foreach ($lines as $line) {
                if ($this->movedSince((int) $line->material_id, $line->material_lot_id === null ? null : (int) $line->material_lot_id, (string) $line->updated_at)) {
                    throw StockCountException::movedSinceCount((string) DB::table('materials')->where('id', $line->material_id)->value('code_key'));
                }
            }

            foreach ($lines as $line) {
                $expected = $this->booked((int) $line->material_id, $line->material_lot_id === null ? null : (int) $line->material_lot_id);
                DB::table('stock_count_lines')->where('id', $line->id)->update(['expected_qty_at_approval' => $expected, 'updated_at' => now()]);
                $difference = (int) $line->counted_qty - $expected;
                $large += $this->variance->isLarge($expected, $difference) ? 1 : 0;
                $differences[] = [$line, $difference];
            }

            if ($large > 0 && $actorId !== null && $lines->contains(static fn (stdClass $line): bool => (int) $line->counted_by_user_id === $actorId)) {
                throw StockCountException::secondPersonRequired($large);
            }

            $this->assertNotBelowReserved($differences);
            // Increases first, so a count that moves stock between two lots of one material never dips below the reservations.
            usort($differences, static fn (array $a, array $b): int => $b[1] <=> $a[1]);
            $written = 0;

            foreach ($differences as [$line, $difference]) {
                if ($difference === 0) {
                    continue;
                }

                $material = Material::query()->findOrFail((int) $line->material_id);
                $lotId = $line->material_lot_id === null ? null : (int) $line->material_lot_id;
                $key = 'stock_count:'.$session->id.':'.$line->id;
                $note = 'stock count '.$publicId;

                try {
                    if ($difference > 0) {
                        $this->ledger->receive($material, $difference, InventoryMovementReason::CountAdjustment, $key, $lotId, $actorId, $note);
                    } else {
                        $this->ledger->withdraw($material, -$difference, InventoryMovementReason::CountAdjustment, $key, $lotId, $actorId, $note, $lotId === null);
                    }
                } catch (InsufficientStockException) {
                    throw StockCountException::lotsExceedCount($material->code_key);
                }

                $written++;
            }

            DB::table('stock_count_sessions')->where('id', $session->id)->update(['status' => 'approved', 'closed_by_user_id' => $actorId, 'closed_at' => now(), 'updated_at' => now()]);
            app(AuditLogger::class)->record('inventory', 'stock_count_approved', 'Stock count approved', ['session' => $publicId, 'adjustments' => $written, 'large_differences' => $large]);

            return $written;
        });
    }

    public function cancel(string $publicId, ?int $actorId): void
    {
        DB::transaction(function () use ($publicId, $actorId): void {
            $session = $this->openSession($publicId);
            DB::table('stock_count_sessions')->where('id', $session->id)->update(['status' => 'cancelled', 'closed_by_user_id' => $actorId, 'closed_at' => now(), 'updated_at' => now()]);
            app(AuditLogger::class)->record('inventory', 'stock_count_cancelled', 'Stock count cancelled', ['session' => $publicId, 'lines' => DB::table('stock_count_lines')->where('stock_count_session_id', $session->id)->count()]);
        });
    }

    /**
     * @param  list<array{0: stdClass, 1: int}>  $differences
     */
    private function assertNotBelowReserved(array $differences): void
    {
        $perMaterial = [];

        foreach ($differences as [$line, $difference]) {
            $perMaterial[(int) $line->material_id] = ($perMaterial[(int) $line->material_id] ?? 0) + $difference;
        }

        foreach ($perMaterial as $materialId => $difference) {
            $level = DB::table('inventory_levels')->where('material_id', $materialId)->first(['on_hand_qty', 'reserved_qty']);

            if ((int) ($level->on_hand_qty ?? 0) + $difference < (int) ($level->reserved_qty ?? 0)) {
                throw StockCountException::belowReserved((string) DB::table('materials')->where('id', $materialId)->value('code_key'), $this->reservedOrders->summary($materialId));
            }
        }
    }

    private function movedSince(int $materialId, ?int $lotId, string $countedAt): bool
    {
        return DB::table('inventory_movements')->where('material_id', $materialId)->where('material_lot_id', $lotId)
            ->where('delta_on_hand', '<>', 0)->where('created_at', '>', $countedAt)->exists();
    }

    private function booked(int $materialId, ?int $lotId): int
    {
        if ($lotId !== null) {
            return (int) DB::table('material_lots')->where('id', $lotId)->value('on_hand_qty');
        }

        $onHand = (int) DB::table('inventory_levels')->where('material_id', $materialId)->value('on_hand_qty');

        return $onHand - (int) DB::table('material_lots')->where('material_id', $materialId)->sum('on_hand_qty');
    }

    private function openSession(string $publicId): stdClass
    {
        $session = DB::table('stock_count_sessions')->where('public_id', $publicId)->lockForUpdate()->first();

        if ($session === null || $session->status !== 'open') {
            throw StockCountException::notOpen();
        }

        return $session;
    }
}
