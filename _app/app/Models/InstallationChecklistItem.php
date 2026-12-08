<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One line of the installation checklist (HZM-39); the wording lives in `installation_checklist_item_translations`, one row per language.
 *
 * @property int $id
 * @property string $public_id
 * @property string|null $product_type_key
 * @property string $stage
 * @property bool $is_mandatory
 * @property int $sort_order
 * @property bool $is_active
 * @property list<string>|null $visit_kinds empty means installation only
 */
#[Fillable(['product_type_key', 'is_mandatory', 'sort_order', 'is_active', 'visit_kinds', 'stage'])]
final class InstallationChecklistItem extends Model
{
    use HasPublicId;
    use RecordsAudit;

    public const string AUDIT_LOG = 'installation';

    protected function casts(): array
    {
        return ['is_mandatory' => 'boolean', 'is_active' => 'boolean', 'visit_kinds' => 'array'];
    }

    /**
     * @return HasMany<InstallationChecklistItemTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(InstallationChecklistItemTranslation::class, 'item_id');
    }
}
