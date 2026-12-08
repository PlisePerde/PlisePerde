<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Exceptions\Pricing\BulkPriceException;
use App\Models\Option;
use App\Services\Catalog\PriceVersionBatch;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

/**
 * Bulk rise or cut of catalogue prices (T-3.8.02). Targets: variant base prices (fixed and per-m² products), matrix
 * cells (matrix products), when asked per-product option overrides, and the shared price of the option values of chosen option groups
 * (`option_value`, which belongs to no single product). A batch may instead carry exact new prices read from a spreadsheet (`sheet`,
 * {@see BulkPriceSheet}). Every write goes through the models so the price
 * version rises and the price history gets its row (SCT-03, KMP-47). Each batch keeps old and new values for an undo.
 * Percentages are signed basis points (1000 = +10 %), rounded half away from zero, and move the amount by that share of its absolute
 * value, so a +10 % change turns a -500 discount into -450 (ADR-0120); fixed values are signed minor units.
 */
final readonly class BulkPriceChange
{
    /** The change is a percentage of the old price (value in basis points). */
    public const string MODE_PERCENT = 'percent';

    /** The change is a fixed amount added to the old price (value in minor units). */
    public const string MODE_FIXED = 'fixed';

    /** Every new price comes from an uploaded spreadsheet; the batch keeps them as its items. */
    public const string MODE_SHEET = 'sheet';

    public function __construct(private BulkPriceTargets $targets) {}

    /**
     * @param  list<int>  $productIds
     * @param  list<int>  $optionGroupIds  option groups whose shared option-value prices change too
     * @return list<array{type: string, id: int, product_id: int|null, old: int, new: int, valid: bool}>
     */
    public function preview(array $productIds, string $mode, int $value, bool $includeOverrides, array $optionGroupIds = []): array
    {
        $rows = [];

        foreach ($this->targets->targets($productIds, $includeOverrides, $optionGroupIds) as $target) {
            $rows[] = $this->row($target, $this->changed($target['old'], $mode, $value));
        }

        return $rows;
    }

    /**
     * The rows a spreadsheet asks for: the same shape as a preview, from exact new prices (minor units) per target.
     *
     * @param  list<array{type: string, id: int, new: int}>  $changes
     * @return list<array{type: string, id: int, product_id: int|null, old: int, new: int, valid: bool}>
     */
    public function previewSheet(array $changes): array
    {
        $rows = [];

        foreach ($changes as $change) {
            $target = $this->targets->lookup($change['type'], $change['id']);

            if ($target === null) {
                throw BulkPriceException::unknownTarget($change['type'], $change['id']);
            }

            $rows[] = $this->row($target, $change['new']);
        }

        return $rows;
    }

    /**
     * Applies now, or schedules the change when `$runAt` is in the future.
     *
     * @param  list<int>  $productIds
     * @param  list<int>  $optionGroupIds
     * @return string public id of the batch
     */
    public function apply(array $productIds, string $mode, int $value, bool $includeOverrides, ?string $note, ?int $actorId, ?CarbonImmutable $runAt = null, array $optionGroupIds = []): string
    {
        $publicId = $this->newPublicId();
        $scheduled = $runAt instanceof CarbonImmutable && $runAt->isFuture();

        if (! $scheduled) {
            $rows = $this->preview($productIds, $mode, $value, $includeOverrides, $optionGroupIds);

            if ($rows === []) {
                throw BulkPriceException::nothingToChange();
            }

            $this->assertValid($rows);
        }

        $batchId = DB::table('price_change_batches')->insertGetId([
            'public_id' => $publicId, 'status' => $scheduled ? 'scheduled' : 'failed', 'mode' => $mode, 'value' => $value, 'include_option_overrides' => $includeOverrides,
            'product_ids' => json_encode($productIds, JSON_THROW_ON_ERROR), 'option_group_ids' => json_encode($optionGroupIds, JSON_THROW_ON_ERROR), 'note' => $note, 'run_at' => $scheduled ? $runAt : null,
            'created_by_user_id' => $actorId, 'created_at' => now(), 'updated_at' => now(),
        ]);

        if (! $scheduled) {
            $this->run($batchId);
        }

        return $publicId;
    }

    /**
     * Applies exact new prices from a spreadsheet now, or keeps them for `$runAt` when that is in the future (the old prices are
     * read again when it runs, so the undo restores what was really there). Nothing changes when one price is out of range.
     *
     * @param  list<array{type: string, id: int, new: int}>  $changes
     * @return string public id of the batch
     */
    public function applySheet(array $changes, ?string $note, ?int $actorId, ?CarbonImmutable $runAt = null): string
    {
        $rows = $this->previewSheet($changes);

        if ($rows === []) {
            throw BulkPriceException::nothingToChange();
        }

        $this->assertValid($rows);
        $scheduled = $runAt instanceof CarbonImmutable && $runAt->isFuture();
        $publicId = $this->newPublicId();
        $productIds = array_values(array_unique(array_filter(array_column($rows, 'product_id'), static fn (mixed $id): bool => $id !== null)));
        sort($productIds);

        DB::transaction(function () use ($rows, $publicId, $scheduled, $productIds, $note, $actorId, $runAt): void {
            $batchId = DB::table('price_change_batches')->insertGetId([
                'public_id' => $publicId, 'status' => $scheduled ? 'scheduled' : 'failed', 'mode' => self::MODE_SHEET, 'value' => 0, 'include_option_overrides' => false,
                'product_ids' => json_encode($productIds, JSON_THROW_ON_ERROR), 'option_group_ids' => json_encode([], JSON_THROW_ON_ERROR), 'note' => $note,
                'run_at' => $scheduled ? $runAt : null, 'created_by_user_id' => $actorId, 'created_at' => now(), 'updated_at' => now(),
            ]);

            $this->storeItems($batchId, $rows);

            if (! $scheduled) {
                $this->run($batchId);
            }
        });

        return $publicId;
    }

    public function revert(string $publicId): void
    {
        DB::transaction(function () use ($publicId): void {
            $batch = DB::table('price_change_batches')->where('public_id', $publicId)->lockForUpdate()->firstOrFail();

            if ($batch->status !== 'applied') {
                throw BulkPriceException::notRevertible((string) $batch->status);
            }

            $items = DB::table('price_change_items')->where('batch_id', $batch->id)->get();
            $moved = $items->filter(fn (object $item): bool => $this->targets->current((string) $item->target_type, (int) $item->target_id) !== (int) $item->new_minor)->count();

            if ($moved > 0) {
                throw BulkPriceException::changedSince($moved);
            }

            app(PriceVersionBatch::class)->collect(function () use ($items): void {
                foreach ($items as $item) {
                    $this->targets->write((string) $item->target_type, (int) $item->target_id, (int) $item->old_minor);
                }
            });

            DB::table('price_change_batches')->where('id', $batch->id)->update(['status' => 'reverted', 'reverted_at' => now(), 'updated_at' => now()]);
        });
    }

    public function run(int $batchId): bool
    {
        return DB::transaction(function () use ($batchId): bool {
            $batch = DB::table('price_change_batches')->where('id', $batchId)->lockForUpdate()->firstOrFail();

            // Cancelled between being picked as due and this lock, or already done: nothing is written.
            if (in_array($batch->status, ['applied', 'cancelled', 'reverted'], true)) {
                return false;
            }

            $rows = $this->rowsOf($batch);

            if ($rows === []) {
                throw BulkPriceException::nothingToChange();
            }

            $this->assertValid($rows);
            DB::table('price_change_items')->where('batch_id', $batchId)->delete();
            $this->storeItems($batchId, $rows);

            // One version raise and history reading per product, not one per changed price row.
            app(PriceVersionBatch::class)->collect(function () use ($rows): void {
                foreach ($rows as $row) {
                    if ($row['new'] !== $row['old']) {
                        $this->targets->write($row['type'], $row['id'], $row['new']);
                    }
                }
            });

            DB::table('price_change_batches')->where('id', $batchId)->update(['status' => 'applied', 'applied_at' => now(), 'last_error' => null, 'updated_at' => now()]);

            return true;
        });
    }

    /**
     * @return list<array{type: string, id: int, product_id: int|null, old: int, new: int, valid: bool}>
     */
    public function rowsOf(stdClass $batch): array
    {
        return $batch->mode === self::MODE_SHEET ? $this->storedRows((int) $batch->id) : $this->preview(
            $this->ids($batch->product_ids), (string) $batch->mode, (int) $batch->value, (bool) $batch->include_option_overrides, $this->ids($batch->option_group_ids ?? null),
        );
    }

    private function newPublicId(): string
    {
        return Str::upper((string) Str::ulid());
    }

    /**
     * @param  array{type: string, id: int, product_id: int|null, old: int}  $target
     * @return array{type: string, id: int, product_id: int|null, old: int, new: int, valid: bool}
     */
    private function row(array $target, int $new): array
    {
        $allowed = $new >= $this->targets->lowestAllowed($target['type']) && $new <= config()->integer('pricing.max_unit_minor');

        // A price that was already zero may stay so; no change may make a sellable price zero.
        return $target + ['new' => $new, 'valid' => $allowed || $new === $target['old']];
    }

    /**
     * @param  list<array{valid: bool}>  $rows
     */
    private function assertValid(array $rows): void
    {
        $invalid = count(array_filter($rows, static fn (array $row): bool => ! $row['valid']));

        if ($invalid > 0) {
            throw BulkPriceException::outOfRange($invalid);
        }
    }

    /**
     * @param  list<array{type: string, id: int, product_id: int|null, old: int, new: int, valid: bool}>  $rows
     */
    private function storeItems(int $batchId, array $rows): void
    {
        foreach ($rows as $row) {
            DB::table('price_change_items')->insert(['batch_id' => $batchId, 'target_type' => $row['type'], 'target_id' => $row['id'], 'product_id' => $row['product_id'], 'old_minor' => $row['old'], 'new_minor' => $row['new']]);
        }
    }

    /**
     * The items a sheet batch was created with, their old price read again from the live catalogue.
     *
     * @return list<array{type: string, id: int, product_id: int|null, old: int, new: int, valid: bool}>
     */
    private function storedRows(int $batchId): array
    {
        $changes = [];

        foreach (DB::table('price_change_items')->where('batch_id', $batchId)->orderBy('id')->get(['target_type', 'target_id', 'new_minor']) as $item) {
            $changes[] = ['type' => (string) $item->target_type, 'id' => (int) $item->target_id, 'new' => (int) $item->new_minor];
        }

        return $this->previewSheet($changes);
    }

    /**
     * @return list<int>
     */
    private function ids(mixed $json): array
    {
        return array_values(array_map(intval(...), (array) json_decode((string) $json, true)));
    }

    private function changed(int $old, string $mode, int $value): int
    {
        if ($mode === self::MODE_FIXED) {
            return $old + $value;
        }

        $delta = intdiv(abs($old * $value) * 2 + 10000, 20000);

        return $old + ($value < 0 ? -$delta : $delta);
    }
}
