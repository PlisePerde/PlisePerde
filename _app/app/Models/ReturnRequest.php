<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Return request (table `returns`).
 *
 * @property int $id
 * @property string $public_id
 * @property int $order_id
 * @property string $status
 * @property string $reason_code
 * @property bool $is_late
 * @property int $exchange_excess_minor
 * @property Carbon $requested_at
 * @property string|null $return_shipping_payer
 * @property Carbon|null $shipment_proof_at
 * @property string|null $shipment_proof_reference
 * @property bool|null $refund_outbound_shipping
 * @property int $refund_deduction_minor
 * @property string|null $refund_deduction_note
 * @property string|null $refund_account_name
 * @property string|null $refund_account_iban
 * @property string|null $refund_account_iban_last4
 */
#[Fillable(['order_id', 'user_id', 'status', 'reason_code', 'customer_note', 'return_shipping_code', 'exchange_order_id', 'is_late', 'version', 'requested_at', 'closed_at', 'exchange_excess_minor', 'return_shipping_payer', 'return_shipping_payer_note', 'refund_outbound_shipping', 'refund_outbound_shipping_note', 'refund_deduction_minor', 'refund_deduction_note', 'refund_account_name', 'refund_account_iban', 'refund_account_iban_last4', 'refund_account_submitted_at', 'shipment_reminded_at', 'contact_channel', 'appointment_id', 'shipment_proof_at', 'shipment_proof_reference', 'shipment_proof_by_user_id'])]
#[Hidden(['refund_account_iban'])]
final class ReturnRequest extends Model
{
    use HasPublicId;

    #[\Override]
    protected $table = 'returns';

    protected function casts(): array
    {
        return ['is_late' => 'boolean', 'requested_at' => 'datetime', 'shipment_proof_at' => 'datetime', 'refund_outbound_shipping' => 'boolean'];
    }
}
