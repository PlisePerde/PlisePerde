<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Ends a supplier contact person's data `privacy.supplier_contact_retention_years` after the relationship ended (ADR-0175,
 * data-retention.md "Tedarikçi yetkilisi"): the supplier is inactive and neither its record, a purchase order nor a goods
 * receipt has been touched since the cut-off. The company record itself stays.
 */
final class SupplierContactPurger
{
    private const int CHUNK = 500;

    /**
     * @return int suppliers whose contact person was removed
     */
    public function purge(): int
    {
        $cutoff = now()->subYears(config()->integer('privacy.supplier_contact_retention_years'))->toDateTimeString();
        $rows = 0;

        DB::table('suppliers as s')
            ->where('s.is_active', false)
            ->where('s.updated_at', '<', $cutoff)
            ->where(static fn (Builder $contact): Builder => $contact->whereNotNull('s.contact_name')->orWhereNotNull('s.email')->orWhereNotNull('s.phone'))
            ->whereNotExists(static fn (Builder $orders): Builder => $orders->selectRaw('1')->from('purchase_orders as p')->whereColumn('p.supplier_id', 's.id')->where('p.updated_at', '>=', $cutoff))
            ->whereNotExists(static fn (Builder $receipts): Builder => $receipts->selectRaw('1')->from('goods_receipts as g')->whereColumn('g.supplier_id', 's.id')->where('g.received_at', '>=', $cutoff))
            ->select('s.id')
            ->chunkById(self::CHUNK, static function ($suppliers) use (&$rows): void {
                $rows += DB::table('suppliers')->whereIn('id', $suppliers->pluck('id')->all())->update(['contact_name' => null, 'email' => null, 'phone' => null]);
            }, 's.id', 'id');

        return $rows;
    }
}
