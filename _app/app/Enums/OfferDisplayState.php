<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Whether an offer can be seen by a visitor now, derived from its switch, its dates and its offered product (BI-02).
 */
enum OfferDisplayState: string implements HasColor, HasLabel
{
    case Live = 'live';
    case Scheduled = 'scheduled';
    case Ended = 'ended';
    case Off = 'off';
    case ProductUnpublished = 'product_unpublished';

    public function getLabel(): string
    {
        return (string) __('order_ops.offer.states.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Live => 'success',
            self::Scheduled => 'info',
            self::ProductUnpublished => 'danger',
            self::Ended, self::Off => 'gray',
        };
    }
}
