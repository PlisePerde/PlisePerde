<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A dealer application sent through the public form (docs/03-domain/b2b.md B2B-05, B2B-49…51). Personal data.
 *
 * @property int $id
 * @property string $public_id
 * @property string $company_name
 * @property string $contact_name
 * @property string $email
 * @property string $phone
 * @property string|null $tax_number
 * @property string|null $city
 * @property string|null $message
 * @property string $locale
 * @property string $status
 * @property string|null $decision_note
 * @property string|null $info_request_note
 * @property Carbon|null $info_requested_at
 * @property string|null $internal_note
 * @property int|null $decided_by_user_id
 * @property int|null $customer_user_id
 * @property Carbon|null $decided_at
 * @property Carbon $received_at
 */
#[Fillable(['company_name', 'contact_name', 'email', 'phone', 'tax_number', 'city', 'message', 'locale', 'status', 'info_request_note', 'info_requested_at', 'decision_note', 'decided_by_user_id', 'customer_user_id', 'decided_at', 'received_at', 'internal_note'])]
final class DealerApplication extends Model
{
    use HasPublicId;

    public const string INFO_REQUESTED = 'info_requested';

    /** Statuses that still wait for a decision. */
    public const array OPEN_STATUSES = ['new', self::INFO_REQUESTED];

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true);
    }

    protected function casts(): array
    {
        return ['info_requested_at' => 'datetime', 'decided_at' => 'datetime', 'received_at' => 'datetime'];
    }
}
