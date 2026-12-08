<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ServiceOfferingKey;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * What a service page adds to its CMS page (spec 082): which service it is about (the key decides the facts and the button beside
 * the text) and its place on the hub. The hub page has no row.
 *
 * @property int $id
 * @property int $page_id
 * @property ServiceOfferingKey $offering_key
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['page_id', 'offering_key', 'sort_order'])]
final class ServiceOffering extends Model
{
    /**
     * @return BelongsTo<Page, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    protected function casts(): array
    {
        return ['offering_key' => ServiceOfferingKey::class];
    }
}
