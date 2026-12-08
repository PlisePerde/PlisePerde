<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InfoPageKey;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Which of the eight single information pages a CMS page is (spec 087). One row per page, one page per key.
 *
 * @property int $id
 * @property int $page_id
 * @property InfoPageKey $info_key
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['page_id', 'info_key'])]
final class InfoPage extends Model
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
        return ['info_key' => InfoPageKey::class];
    }
}
