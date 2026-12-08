<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One try to pay an order with a provider (card, bank transfer, cash on delivery). Payment services write the rows with the
 * query builder inside their transactions; this model only lets screens read them through relations.
 *
 * @property int $id
 * @property int $order_id
 * @property string $provider
 * @property string $status
 * @property string $provider_scope
 * @property string|null $failure_code
 */
#[Fillable(['order_id', 'attempt_no', 'provider', 'provider_scope', 'provider_payment_id', 'provider_conversation_key', 'status', 'amount_minor', 'currency_code', 'installment_count', 'installment_fee_minor', 'failure_code', 'failure_message_key', 'expires_at'])]
final class PaymentAttempt extends Model {}
