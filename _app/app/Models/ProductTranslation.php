<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\ListingCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $product_id
 * @property string $locale
 * @property string $name
 * @property string|null $short_description
 * @property string|null $safety_warning
 * @property string|null $limitations
 * @property string|null $material
 * @property string|null $description
 * @property bool $is_ready
 * @property string|null $description_draft
 * @property Carbon|null $source_changed_at
 * @property Carbon|null $ai_drafted_at
 * @property string $name_folded
 */
#[ObservedBy(ListingCacheObserver::class)]
#[Fillable(['product_id', 'locale', 'name', 'short_description', 'description', 'safety_warning', 'limitations', 'material', 'name_folded', 'is_ready', 'description_draft', 'source_changed_at', 'ai_drafted_at'])]
final class ProductTranslation extends Model
{
    #[\Override]
    protected $table = 'product_translations';

    #[\Override]
    public $timestamps = false;

    protected function casts(): array
    {
        return ['content_blocks' => 'array', 'is_ready' => 'boolean', 'source_changed_at' => 'datetime', 'ai_drafted_at' => 'datetime'];
    }
}
