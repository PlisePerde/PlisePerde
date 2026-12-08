<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Virtual folder of the media library; moving a file between folders never changes its path on disk (ICR-42).
 *
 * @property int $id
 * @property int|null $parent_id
 * @property string $name
 * @property int $sort_order
 */
#[Fillable(['parent_id', 'name', 'sort_order'])]
final class MediaFolder extends Model
{
    use RecordsAudit;

    public const string AUDIT_LOG = 'content';

    #[\Override]
    protected $table = 'media_folders';
}
