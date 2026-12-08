<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One saved version of the text staff add to an e-mail template in one language; a null body is a return to the default (CK-028).
 *
 * @property int $id
 * @property string $public_id
 * @property string $template_key
 * @property string $locale
 * @property int $version_no
 * @property string|null $body_html
 * @property int|null $changed_by
 * @property Carbon $created_at
 */
#[Fillable(['template_key', 'locale', 'version_no', 'body_html', 'changed_by'])]
final class NotificationTemplateVersion extends Model
{
    use HasPublicId;
    use RecordsAudit;

    public const string AUDIT_LOG = 'content';

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
