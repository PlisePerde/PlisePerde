<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use App\Enums\Concerns\ListsValues;
use Filament\Support\Contracts\HasLabel;

/**
 * Moderation state of a customer review or store review (`reviews.status`, `store_reviews.status`).
 */
enum ModerationStatus: string implements HasLabel
{
    use HasTranslatedLabel;
    use ListsValues;

    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Hidden = 'hidden';

    public static function labelGroup(): string
    {
        return 'customer.reviews.statuses';
    }
}
