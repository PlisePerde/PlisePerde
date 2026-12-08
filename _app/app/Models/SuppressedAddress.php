<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A recipient we must not message on a channel (bounced, complained, unsubscribed or added by hand). Only the hash is kept.
 *
 * @property int $id
 * @property string $channel
 * @property string $address_key
 * @property string $reason
 * @property Carbon $created_at
 */
#[Fillable(['channel', 'address_key', 'reason', 'created_at'])]
final class SuppressedAddress extends Model
{
    use RecordsAudit;

    public const string AUDIT_LOG = 'customers';

    #[\Override]
    protected $table = 'suppression_list';

    #[\Override]
    public $timestamps = false;

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
