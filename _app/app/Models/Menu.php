<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MenuLocation;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One navigation menu: a location in one language (docs/04-database/schema/content.md §1).
 *
 * @property int $id
 * @property string $public_id
 * @property MenuLocation $location_key
 * @property string $locale
 */
#[Fillable(['location_key', 'locale'])]
final class Menu extends Model
{
    use HasPublicId;

    protected function casts(): array
    {
        return ['location_key' => MenuLocation::class];
    }

    /**
     * @return HasMany<MenuItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class)->orderBy('sort_order')->orderBy('id');
    }
}
