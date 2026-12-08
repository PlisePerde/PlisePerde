<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Whether one e-mail template may be sent (CK-028); a template without a row is on.
 *
 * @property int $id
 * @property string $public_id
 * @property string $template_key
 * @property bool $is_enabled
 */
#[Fillable(['template_key', 'is_enabled'])]
final class NotificationTemplateState extends Model
{
    use HasPublicId;
    use RecordsAudit;

    public const string AUDIT_LOG = 'content';

    protected function casts(): array
    {
        return ['is_enabled' => 'boolean'];
    }
}
