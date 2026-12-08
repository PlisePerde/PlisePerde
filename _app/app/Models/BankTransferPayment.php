<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BankTransferStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string|null $public_id
 * @property int $order_id
 * @property string $bank_name_snapshot
 * @property string $account_holder_snapshot
 * @property string $iban_snapshot
 * @property string $currency_code
 * @property int $amount_minor
 * @property string $status
 * @property Carbon $expires_at
 * @property Carbon|null $extended_at
 * @property Carbon|null $decided_at
 * @property string|null $decision_note
 * @property Carbon|null $transfer_received_at
 */
final class BankTransferPayment extends Model
{
    #[\Override]
    protected $fillable = [];

    #[\Override]
    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    protected function casts(): array
    {
        return ['transfer_received_at' => 'datetime', 'expires_at' => 'datetime', 'decided_at' => 'datetime', 'extended_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return HasMany<BankTransferReceipt, $this>
     */
    public function receipts(): HasMany
    {
        return $this->hasMany(BankTransferReceipt::class);
    }

    public function isOpen(): bool
    {
        return BankTransferStatus::tryFrom($this->status)?->isOpen() === true;
    }
}
