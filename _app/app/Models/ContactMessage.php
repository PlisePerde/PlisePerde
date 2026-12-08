<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property string $kind
 * @property string|null $topic
 * @property string $name
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $preferred_time
 * @property string|null $message
 * @property string $locale
 * @property string $status
 * @property string|null $internal_note
 * @property int|null $handled_by_user_id
 * @property Carbon|null $handled_at
 * @property Carbon $received_at
 */
#[Fillable(['kind', 'topic', 'name', 'email', 'phone', 'preferred_time', 'message', 'locale', 'status', 'internal_note', 'handled_by_user_id', 'handled_at', 'received_at'])]
final class ContactMessage extends Model
{
    use HasPublicId;

    public const string MESSAGE = 'message';

    public const string CALLBACK = 'callback';

    public const string NEW = 'new';

    public const string DONE = 'done';

    protected function casts(): array
    {
        return ['handled_at' => 'datetime', 'received_at' => 'datetime'];
    }
}
