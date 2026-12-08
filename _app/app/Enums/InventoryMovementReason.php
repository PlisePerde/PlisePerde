<?php

declare(strict_types=1);

namespace App\Enums;

enum InventoryMovementReason: string
{
    case OpeningBalance = 'opening_balance';
    case GoodsReceipt = 'goods_receipt';
    case Reservation = 'reservation';
    case ReservationRelease = 'reservation_release';
    case ProductionIssue = 'production_issue';
    case ProductionWaste = 'production_waste';
    case CountAdjustment = 'count_adjustment';
    case ReturnRestock = 'return_restock';
    case SalvageAdjustment = 'salvage_adjustment';
    case SupplierReturn = 'supplier_return';
}
