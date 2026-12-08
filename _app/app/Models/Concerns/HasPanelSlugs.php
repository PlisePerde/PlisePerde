<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Slug;
use App\ValueObjects\SeoTarget;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The storefront slugs of a record, one per language, for lists that print an address per row.
 */
trait HasPanelSlugs
{
    /**
     * @return HasMany<Slug, $this>
     */
    public function panelSlugs(): HasMany
    {
        return $this->hasMany(Slug::class, SeoTarget::of((new static)->forceFill(['id' => 0]))->column);
    }
}
