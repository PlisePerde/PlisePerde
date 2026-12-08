<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

enum ProductType: string implements HasLabel
{
    use HasTranslatedLabel;
    case MadeToMeasure = 'made_to_measure';
    case Standard = 'standard';
    case Service = 'service';
    case FabricSample = 'fabric_sample';

    /**
     * Withdrawal-right exception follows from the type alone (MSF-10).
     */
    public function isWithdrawalExempt(): bool
    {
        return $this === self::MadeToMeasure;
    }

    /**
     * The customer types a width and a height (KAT-26, KAT-30); no other type has a size.
     */
    public function requiresDimensions(): bool
    {
        return $this === self::MadeToMeasure;
    }

    /**
     * Each variant stands for one fabric colour (KAT-20, Q-70); a standard product and a service have one default variant.
     */
    public function variantsAreFabrics(): bool
    {
        return $this === self::MadeToMeasure || $this === self::FabricSample;
    }

    /**
     * The line becomes a production job in the workshop (catalog.md §2.1).
     */
    public function requiresProduction(): bool
    {
        return $this === self::MadeToMeasure;
    }

    /**
     * Something travels to the customer: every type except a service performed on site.
     */
    public function isShippable(): bool
    {
        return $this !== self::Service;
    }

    /**
     * Allowed price strategies (KAT-04). A made-to-measure product takes a fixed price only as a marked exception.
     *
     * @return list<PricingStrategy>
     */
    public function allowedPricingStrategies(bool $isFixedPriceException = false): array
    {
        if ($this !== self::MadeToMeasure) {
            return [PricingStrategy::Fixed];
        }

        return $isFixedPriceException ? [PricingStrategy::Area, PricingStrategy::Matrix, PricingStrategy::Fixed] : [PricingStrategy::Area, PricingStrategy::Matrix];
    }

    public static function labelGroup(): string
    {
        return 'admin.catalog.type_options';
    }
}
