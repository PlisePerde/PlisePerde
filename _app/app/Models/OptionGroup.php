<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OptionDisplayMode;
use App\Enums\OptionSelectionMode;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\IsNeverDeleted;
use App\Models\Contracts\Translatable;
use App\Observers\ListingCacheObserver;
use Database\Factories\OptionGroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code_key
 * @property OptionSelectionMode $selection_mode
 * @property OptionDisplayMode $display_mode
 * @property int $sort_order
 * @property bool $is_active
 * @property bool $is_asked_before_size
 * @property bool $is_feature_only
 * @property bool $is_quick_filter
 */
#[ObservedBy(ListingCacheObserver::class)]
#[Fillable(['code_key', 'selection_mode', 'display_mode', 'sort_order', 'is_active', 'is_asked_before_size', 'is_feature_only', 'is_quick_filter'])]
final class OptionGroup extends Model implements Translatable
{
    /** @use HasFactory<OptionGroupFactory> */
    use HasFactory;

    /** @use HasTranslations<OptionGroupTranslation> */
    use HasTranslations;

    use IsNeverDeleted;

    /** The group whose values are the fabrics a made-to-measure product is sold in. */
    public const string FABRIC_CODE = 'fabric';

    #[\Override]
    protected $table = 'option_groups';

    protected function casts(): array
    {
        return [
            'selection_mode' => OptionSelectionMode::class,
            'display_mode' => OptionDisplayMode::class,
            'is_active' => 'boolean',
            'is_asked_before_size' => 'boolean',
            'is_feature_only' => 'boolean',
            'is_quick_filter' => 'boolean',
        ];
    }

    protected function translationModel(): string
    {
        return OptionGroupTranslation::class;
    }

    /**
     * @return HasMany<Option, $this>
     */
    public function options(): HasMany
    {
        return $this->hasMany(Option::class, 'option_group_id');
    }

    /**
     * Admin URLs carry the readable code, never the internal id (ADM-03).
     */
    public function getRouteKeyName(): string
    {
        return 'code_key';
    }
}
