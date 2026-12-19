<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FabricEdge;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One fabric series of a catalogue page (spec 112): the product category whose fabrics it shows, the cross-section they are drawn with
 * and its place in the catalogue.
 *
 * @property int $id
 * @property int $catalog_page_id
 * @property int $category_id
 * @property FabricEdge $edge_key
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table('catalog_series')]
#[Fillable(['catalog_page_id', 'category_id', 'edge_key', 'sort_order'])]
final class CatalogSeries extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['edge_key' => FabricEdge::class];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<CatalogSeriesTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(CatalogSeriesTranslation::class);
    }
}
