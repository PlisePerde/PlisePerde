<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One incoming movement of an imported bank export; BankStatements owns every write.
 *
 * @property int $id
 * @property string $public_id
 * @property Carbon $booked_on
 * @property int $amount_minor
 * @property string $currency_code
 * @property string $description
 * @property string|null $payer
 * @property string $status
 * @property int|null $bank_transfer_payment_id
 * @property int|null $imported_by_user_id
 * @property Carbon $imported_at
 * @property int|null $decided_by_user_id
 * @property Carbon|null $decided_at
 */
#[Fillable(['line_hash', 'booked_on', 'amount_minor', 'currency_code', 'description', 'payer', 'status', 'bank_transfer_payment_id', 'imported_by_user_id', 'imported_at', 'decided_by_user_id', 'decided_at'])]
final class BankStatementLine extends Model
{
    use HasPublicId;

    public const string OPEN = 'open';

    public const string MATCHED = 'matched';

    public const string DISMISSED = 'dismissed';

    #[\Override]
    public $timestamps = false;

    protected function casts(): array
    {
        return ['booked_on' => 'date', 'amount_minor' => 'integer', 'imported_at' => 'datetime', 'decided_at' => 'datetime'];
    }
}
