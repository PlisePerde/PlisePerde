<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use App\Enums\Concerns\ListsValues;
use Filament\Support\Contracts\HasLabel;

/**
 * Lifecycle status shared by coupons and campaigns (`promotions.status`).
 */
enum PromotionStatus: string implements HasLabel
{
    use HasTranslatedLabel;
    use ListsValues;

    case Draft = 'draft';
    case Active = 'active';
    case Paused = 'paused';
    case Ended = 'ended';

    public static function labelGroup(): string
    {
        return 'admin.coupons.statuses';
    }
}
