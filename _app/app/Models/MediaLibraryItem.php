<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasStandardMedia;
use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;

/**
 * Owner of a library file that belongs to no record (Q-119): one row per uploaded file, holding it in the `library` collection.
 *
 * @property int $id
 * @property int|null $created_by_user_id
 */
#[Fillable(['created_by_user_id'])]
final class MediaLibraryItem extends Model implements HasMedia
{
    use HasStandardMedia;
    use RecordsAudit;

    public const string AUDIT_LOG = 'content';

    public const string COLLECTION = 'library';
}
