<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

enum PriceAdjustmentKind: string implements HasLabel
{
    use HasTranslatedLabel;
    case None = 'none';
    case Fixed = 'fixed';
    case PerArea = 'per_area';
    case Percent = 'percent';

    /**
     * Zeroes the amount field the kind does not use (the table's CHECK constraints demand it): a hidden form field keeps its old
     * value, so a kind change would otherwise be refused by the database or leave a stale amount behind.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function clearUnused(array $data): array
    {
        $kind = self::tryFrom((string) ($data['price_adjustment_kind'] ?? ''));

        if (! $kind instanceof self) {
            return $data;
        }

        if (! in_array($kind, [self::Fixed, self::PerArea], true)) {
            $data['price_adjustment_minor'] = 0;
        }

        if ($kind !== self::Percent) {
            $data['price_adjustment_bp'] = 0;
        }

        return $data;
    }

    public static function labelGroup(): string
    {
        return 'admin.catalog.adjustment_options';
    }
}
