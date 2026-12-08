<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A payment receipt the customer uploaded for a reported bank transfer; the file lives on the private disk.
 *
 * @property int $id
 * @property int $bank_transfer_payment_id
 * @property string $original_name
 * @property string $path
 * @property Carbon $uploaded_at
 */
#[Fillable(['bank_transfer_payment_id', 'uploaded_via', 'path', 'original_name', 'mime', 'size_kb', 'content_sha256', 'uploaded_by_user_id', 'uploaded_at', 'note'])]
final class BankTransferReceipt extends Model
{
    /** The path of a receipt whose file the periodic erasure removed (data-retention.md); the row stays as the record. */
    public const string ERASED_PATH_PREFIX = 'purged:';

    #[\Override]
    public $timestamps = false;

    protected function casts(): array
    {
        return ['uploaded_at' => 'datetime'];
    }

    /**
     * Receipts whose file is still on the disk.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function stored(Builder $query): void
    {
        $query->where('path', 'not like', self::ERASED_PATH_PREFIX.'%');
    }
}
