<?php

declare(strict_types=1);

namespace App\Filament\Resources\StockMovements;

use App\Filament\Resources\ProductionJobs\ProductionJobResource;
use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use App\Filament\Resources\ReturnRequests\ReturnRequestResource;
use App\Models\InventoryMovement;
use App\Models\ProductionJob;
use App\Models\PurchaseOrder;
use App\Models\ReturnRequest;
use App\Services\Inventory\MovementNote;
use Illuminate\Support\Facades\DB;

/**
 * The record a stock movement came from, with its page for staff who may open it.
 */
final class MovementOrigin
{
    public static function label(InventoryMovement $movement): ?string
    {
        return match (true) {
            $movement->getAttribute('goods_receipt_item_id') !== null => (string) __('stock_origin.purchase'),
            $movement->getAttribute('production_job_id') !== null => (string) __('stock_origin.production'),
            $movement->getAttribute('return_item_id') !== null => (string) __('stock_origin.return'),
            MovementNote::isCount((string) $movement->getAttribute('note')) => (string) __('stock_origin.count'),
            $movement->getAttribute('reservation_id') !== null => (string) __('stock_origin.reservation'),
            default => null,
        };
    }

    public static function url(InventoryMovement $movement): ?string
    {
        if (($item = $movement->getAttribute('goods_receipt_item_id')) !== null) {
            $order = PurchaseOrder::query()->find(DB::table('goods_receipt_items as i')->join('goods_receipts as r', 'r.id', '=', 'i.goods_receipt_id')->where('i.id', $item)->value('r.purchase_order_id'));

            return $order instanceof PurchaseOrder && PurchaseOrderResource::canView($order) ? PurchaseOrderResource::getUrl('view', ['record' => $order]) : null;
        }

        if (($jobId = $movement->getAttribute('production_job_id')) !== null) {
            $job = ProductionJob::query()->find($jobId);

            return $job instanceof ProductionJob && ProductionJobResource::canView($job) ? ProductionJobResource::getUrl('view', ['record' => $job]) : null;
        }

        if (($returnItem = $movement->getAttribute('return_item_id')) !== null) {
            $return = ReturnRequest::query()->find(DB::table('return_items')->where('id', $returnItem)->value('return_id'));

            return $return instanceof ReturnRequest && ReturnRequestResource::canView($return) ? ReturnRequestResource::getUrl('view', ['record' => $return]) : null;
        }

        return null;
    }

    /**
     * The stock count writes a technical note; staff read it in their language.
     */
    public static function note(string $note): string
    {
        return MovementNote::readable($note);
    }
}
