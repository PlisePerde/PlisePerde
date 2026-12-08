<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CorporatePageKey;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Which corporate page a CMS page is (spec 090). One row per page, one page per key; the hub has the key `hub`.
 *
 * @property int $id
 * @property int $page_id
 * @property CorporatePageKey $corporate_key
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['page_id', 'corporate_key'])]
final class CorporatePage extends Model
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
        return ['corporate_key' => CorporatePageKey::class];
    }
}
