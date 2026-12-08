<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use Illuminate\Support\Facades\DB;

/**
 * Past bulk price changes, one page at a time, with who made them and how much they touched (AE-04).
 */
final class BulkPriceHistory
{
    public function count(): int
    {
        return DB::table('price_change_batches')->count();
    }

    /**
     * @return list<\stdClass>
     */
    public function page(int $page, int $perPage): array
    {
        return array_values(DB::table('price_change_batches as b')->leftJoin('users as u', 'u.id', '=', 'b.created_by_user_id')->orderByDesc('b.id')->forPage($page, $perPage)
            ->select(['b.public_id', 'b.status', 'b.mode', 'b.value', 'b.note', 'b.last_error', 'b.cancel_reason', 'b.applied_at', 'b.run_at', 'b.created_at', 'u.name as author'])
            ->addSelect([
                'price_count' => DB::table('price_change_items')->selectRaw('count(*)')->whereColumn('batch_id', 'b.id'),
                'product_count' => DB::table('price_change_items')->selectRaw('count(distinct product_id)')->whereColumn('batch_id', 'b.id'),
            ])->get()->all());
    }

    /**
     * @return list<array{type: string, id: int, product_id: int|null, old: int, new: int, valid: bool}>
     */
    public function items(string $publicId, int $limit): array
    {
        return array_values(DB::table('price_change_items as i')->join('price_change_batches as b', 'b.id', '=', 'i.batch_id')->where('b.public_id', $publicId)->orderBy('i.id')->limit($limit)
            ->get(['i.target_type', 'i.target_id', 'i.product_id', 'i.old_minor', 'i.new_minor'])
            ->map(static fn (object $row): array => ['type' => (string) $row->target_type, 'id' => (int) $row->target_id, 'product_id' => $row->product_id === null ? null : (int) $row->product_id, 'old' => (int) $row->old_minor, 'new' => (int) $row->new_minor, 'valid' => true])->all());
    }
}
