<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $public_id
 * @property string|null $locale
 * @property bool $is_active
 * @property bool $is_one_way
 */
#[Fillable(['locale', 'is_active', 'is_one_way'])]
final class SearchSynonymGroup extends Model
{
    use RecordsAudit;

    public const string AUDIT_LOG = 'settings';

    use HasPublicId;

    #[\Override]
    protected $table = 'search_synonym_groups';

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_one_way' => 'boolean'];
    }
}
