<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A free label the staff gives library files to find them again (ICR-44).
 *
 * @property int $id
 * @property string $name
 */
#[Fillable(['name'])]
final class MediaTag extends Model
{
    public const int MAX_LENGTH = 60;

    /**
     * @return BelongsToMany<Media, $this>
     */
    public function media(): BelongsToMany
    {
        return $this->belongsToMany(Media::class, 'media_tag_assignments', 'media_tag_id', 'media_id');
    }
}
