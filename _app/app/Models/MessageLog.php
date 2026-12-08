<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MessageLogStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One delivery attempt of a message (BLD-47). Append-only: the admin screen only reads it.
 *
 * @property int $id
 * @property string $channel
 * @property string $purpose
 * @property string $template_key
 * @property string $locale
 * @property string|null $recipient_key
 * @property string|null $recipient_masked
 * @property string $provider
 * @property MessageLogStatus $status
 * @property string|null $error_code
 * @property int $attempt_count
 * @property string|null $dedup_key
 * @property Carbon $queued_at
 */
#[Fillable(['channel', 'purpose', 'template_key', 'locale', 'recipient_key', 'user_id', 'order_id', 'provider', 'provider_message_id', 'status', 'error_code', 'queued_at', 'sent_at', 'delivered_at', 'recipient_purged_at', 'automation_run_id', 'recipient_masked', 'attempt_count', 'dedup_key', 'template_version'])]
final class MessageLog extends Model
{
    #[\Override]
    protected $table = 'message_logs';

    #[\Override]
    public $timestamps = false;

    protected function casts(): array
    {
        return ['status' => MessageLogStatus::class, 'queued_at' => 'datetime', 'sent_at' => 'datetime', 'delivered_at' => 'datetime'];
    }
}
