<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A data-subject request (KVKK/GDPR, SSY-10) handled by staff on the privacy request screen.
 *
 * @property int $id
 * @property string $public_id
 * @property int|null $user_id
 * @property string $subject_key
 * @property string $kind
 * @property string $status
 * @property Carbon $due_date
 * @property string|null $contact_email
 * @property int|null $handled_by_user_id
 * @property string|null $note
 * @property Carbon|null $verified_at
 * @property Carbon|null $completed_at
 * @property string|null $response_channel
 * @property string|null $response_text
 * @property Carbon|null $responded_at
 * @property Carbon|null $export_prepared_at
 * @property Carbon $created_at
 */
#[Fillable(['user_id', 'subject_key', 'kind', 'status', 'verified_at', 'due_date', 'completed_at', 'export_media_id', 'erasure_scope_snapshot', 'handled_by_user_id', 'note', 'contact_email', 'contact_locale', 'description', 'verify_token_hash', 'verify_expires_at', 'response_channel', 'response_text', 'responded_at', 'export_prepared_at'])]
final class PrivacyRequest extends Model
{
    use HasPublicId;

    public const array OPEN_STATUSES = ['received', 'verifying', 'in_progress'];

    public const array STATUSES = ['received', 'verifying', 'in_progress', 'completed', 'rejected', 'rejected_unverified'];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'verified_at' => 'datetime', 'completed_at' => 'datetime', 'responded_at' => 'datetime', 'export_prepared_at' => 'datetime'];
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true);
    }

    public function isOverdue(): bool
    {
        return $this->isOpen() && $this->due_date->lt(Carbon::today());
    }
}
