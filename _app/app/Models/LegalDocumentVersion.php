<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\PageCacheObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One language version of a legal text. Changes go through LegalVersionService only; a published version never changes.
 *
 * @property int $id
 * @property int $legal_document_id
 * @property string $locale
 * @property int $version_no
 * @property string $body
 * @property string $content_hash
 * @property string $status
 * @property string $drafted_by
 * @property int|null $edited_by_user_id
 * @property int|null $published_by_user_id
 * @property string|null $approver_name
 * @property Carbon|null $effective_at
 */
#[ObservedBy(PageCacheObserver::class)]
final class LegalDocumentVersion extends Model
{
    #[\Override]
    protected $fillable = [];

    /**
     * @return BelongsTo<User, $this>
     */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by_user_id');
    }

    protected function casts(): array
    {
        return ['effective_at' => 'datetime', 'approved_at' => 'datetime', 'published_at' => 'datetime', 'retired_at' => 'datetime'];
    }
}
