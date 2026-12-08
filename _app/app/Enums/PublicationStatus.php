<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

enum PublicationStatus: string implements HasLabel
{
    use HasTranslatedLabel;
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';

    public static function labelGroup(): string
    {
        return 'admin.catalog.status';
    }
}
