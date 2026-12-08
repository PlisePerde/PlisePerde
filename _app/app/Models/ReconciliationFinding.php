<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ReconciliationSeverity;
use App\Enums\ReconciliationStatus;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One difference a reconciliation report or a provider notification found (SSY-09). Reports and the payment services write the
 * rows; staff only take one over or close it with a reason.
 *
 * @property int $id
 * @property string $public_id
 * @property string $check_key
 * @property string $subject_key
 * @property string|null $provider
 * @property int|null $order_id
 * @property string $detail
 * @property int|null $expected_value
 * @property int|null $actual_value
 * @property ReconciliationStatus $status
 * @property ReconciliationSeverity $severity
 * @property int|null $resolved_by_user_id
 * @property string|null $resolution_note
 * @property Carbon $created_at
 * @property Carbon|null $last_seen_at
 * @property Carbon|null $resolved_at
 */
#[Fillable(['status', 'resolved_by_user_id', 'resolution_operation_key', 'resolution_note', 'resolved_at'])]
final class ReconciliationFinding extends Model
{
    use HasPublicId;

    #[\Override]
    protected $table = 'reconciliation_findings';

    #[\Override]
    public $timestamps = false;

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<User, $this> */
    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by_user_id');
    }

    protected function casts(): array
    {
        return [
            'status' => ReconciliationStatus::class,
            'severity' => ReconciliationSeverity::class,
            'expected_value' => 'integer',
            'actual_value' => 'integer',
            'created_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }
}
