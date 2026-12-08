<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One item of the production quality checklist, for one category or for every product (URT-18). Items are switched off,
 * never deleted, so stored results keep their meaning.
 *
 * @property int $id
 * @property int|null $category_id
 * @property string $label
 * @property string|null $description how the point is checked, shown under the item in the production checklist
 * @property int $sort_order
 * @property bool $is_active
 */
#[Fillable(['category_id', 'label', 'description', 'sort_order', 'is_active'])]
final class QualityChecklistItem extends Model
{
    use RecordsAudit;

    public const string AUDIT_LOG = 'production';

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
