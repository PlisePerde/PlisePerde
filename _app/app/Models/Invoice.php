<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $public_id
 * @property int $order_id
 * @property int|null $related_invoice_id
 * @property string $kind
 * @property string $document_type
 * @property string $provider
 * @property string $operation_key
 * @property string|null $provider_document_id
 * @property string|null $document_number
 * @property string $status
 * @property string $currency_code
 * @property int $total_minor
 * @property int $tax_minor
 * @property Carbon|null $issued_at
 * @property Carbon|null $emailed_at
 * @property string|null $last_error
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $pdf_path
 * @property Carbon|null $failure_alerted_at
 * @property string|null $provider_scope
 * @property Carbon|null $cancelled_at
 * @property string|null $cancellation_reason
 * @property string|null $cancellation_source
 * @property string|null $provider_state
 * @property Carbon|null $provider_state_checked_at
 * @property int|null $replaces_invoice_id
 */
final class Invoice extends Model
{
    use HasPublicId;

    #[\Override]
    protected $fillable = [];

    protected function casts(): array
    {
        return ['issued_at' => 'datetime', 'emailed_at' => 'datetime', 'failure_alerted_at' => 'datetime', 'cancelled_at' => 'datetime', 'provider_state_checked_at' => 'datetime'];
    }
}
