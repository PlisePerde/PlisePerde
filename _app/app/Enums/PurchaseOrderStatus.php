<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use App\Enums\Concerns\ListsValues;
use Filament\Support\Contracts\HasLabel;

/**
 * Where a purchase order stands (`purchase_orders.status`, SAT-11).
 */
enum PurchaseOrderStatus: string implements HasLabel
{
    use HasTranslatedLabel;
    use ListsValues;

    case Draft = 'draft';
    case Sent = 'sent';
    case PartiallyReceived = 'partially_received';
    case Received = 'received';
    case Cancelled = 'cancelled';

    public static function labelGroup(): string
    {
        return 'admin.purchasing.statuses';
    }
}
