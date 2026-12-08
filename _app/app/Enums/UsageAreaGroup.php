<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * The groups the usage areas hub lists its pages under (spec 081). The order of the cases is the order on the hub; the name and
 * the one-line introduction of each group are language strings (`store.usage_areas.group_names` and `group_intros`).
 */
enum UsageAreaGroup: string implements HasLabel
{
    use HasTranslatedLabel;
    case Housing = 'housing';
    case Commercial = 'commercial';
    case SpecialSpace = 'special_space';
    case SpecialStructure = 'special_structure';
    case Vehicle = 'vehicle';
    case Geometric = 'geometric';
    case HealthEducation = 'health_education';

    public static function labelGroup(): string
    {
        return 'store.usage_areas.group_names';
    }

    public function introduction(): string
    {
        return (string) __('store.usage_areas.group_intros.'.$this->value);
    }
}
