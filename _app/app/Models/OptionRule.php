<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DimensionAxis;
use App\Enums\OptionRuleKind;
use App\Observers\ListingCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int|null $product_id
 * @property OptionRuleKind $rule_kind
 * @property int $if_option_id
 * @property int|null $then_option_group_id
 * @property int|null $then_option_id
 * @property DimensionAxis|null $dimension_axis
 * @property int|null $dimension_value_mm
 * @property bool $is_active
 */
#[ObservedBy(ListingCacheObserver::class)]
#[Fillable(['product_id', 'rule_kind', 'if_option_id', 'then_option_group_id', 'then_option_id', 'dimension_axis', 'dimension_value_mm', 'is_active'])]
final class OptionRule extends Model
{
    #[\Override]
    protected $table = 'option_rules';

    protected function casts(): array
    {
        return [
            'rule_kind' => OptionRuleKind::class,
            'dimension_axis' => DimensionAxis::class,
            'is_active' => 'boolean',
        ];
    }
}
