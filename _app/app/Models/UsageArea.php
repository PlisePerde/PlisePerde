<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UsageAreaGroup;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * What a usage area page adds to its CMS page (spec 081): the group it is listed under on the hub and its place inside that
 * group. The hub page has no row.
 *
 * @property int $id
 * @property int $page_id
 * @property UsageAreaGroup $group_key
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['page_id', 'group_key', 'sort_order'])]
final class UsageArea extends Model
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
        return ['group_key' => UsageAreaGroup::class];
    }
}
