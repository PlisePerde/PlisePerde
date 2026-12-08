<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\HasTranslations;
use App\Models\Concerns\IsNeverDeleted;
use App\Models\Concerns\RecordsAudit;
use App\Models\Contracts\Translatable;
use App\Observers\PageCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Products that are one article in different colours, each with its own page (ADR-0753).
 *
 * @property int $id
 * @property string $public_id
 * @property string $code_key
 * @property bool $is_active
 */
#[ObservedBy(PageCacheObserver::class)]
#[Fillable(['code_key', 'is_active'])]
final class ColourSeries extends Model implements Translatable
{
    use HasPublicId;

    /** @use HasTranslations<ColourSeriesTranslation> */
    use HasTranslations;

    use IsNeverDeleted;
    use RecordsAudit;

    public const string AUDIT_LOG = 'content';

    #[\Override]
    protected $table = 'colour_series';

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'colour_series_products', 'colour_series_id', 'product_id');
    }

    protected function translationModel(): string
    {
        return ColourSeriesTranslation::class;
    }

    public function getForeignKey(): string
    {
        return 'colour_series_id';
    }
}
