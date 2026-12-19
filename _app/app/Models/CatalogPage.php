<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * What a catalogue page adds to its CMS page (spec 085): the fabric series it shows (spec 112) and its place on the hub. The hub page
 * has no row.
 *
 * @property int $id
 * @property int $page_id
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['page_id', 'sort_order'])]
final class CatalogPage extends Model
{
    /**
     * The series in the order of the catalogue.
     *
     * @return HasMany<CatalogSeries, $this>
     */
    public function series(): HasMany
    {
        return $this->hasMany(CatalogSeries::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return BelongsTo<Page, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }
}
