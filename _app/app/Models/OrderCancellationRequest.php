<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A customer's request to cancel a paid, unshipped order; the staff decide (SPR-19).
 *
 * @property int $id
 * @property int $order_id
 * @property string $channel
 * @property string|null $reason
 * @property Carbon|null $created_at
 * @property string|null $decision
 * @property string|null $decision_note
 * @property int|null $decided_by_user_id
 * @property Carbon|null $decided_at
 */
#[Fillable(['order_id', 'channel', 'reason', 'created_at', 'decision', 'decision_note', 'decided_by_user_id', 'decided_at'])]
final class OrderCancellationRequest extends Model
{
    public const null UPDATED_AT = null;

    public const string STOREFRONT = 'storefront';

    /** The channels staff may record a request for (the storefront one comes from the customer's own page). */
    public const array STAFF_CHANNELS = ['whatsapp', 'phone'];

    public const string APPROVED = 'approved';

    public const string REJECTED = 'rejected';

    /**
     * Requests staff have not decided yet.
     *
     * @param  Builder<OrderCancellationRequest>  $query
     */
    #[Scope]
    protected function awaitingDecision(Builder $query): void
    {
        $query->whereNull('decision');
    }

    protected function casts(): array
    {
        return ['decided_at' => 'datetime'];
    }
}
