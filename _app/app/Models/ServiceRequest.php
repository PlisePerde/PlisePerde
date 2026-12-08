<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $public_id
 * @property int|null $user_id
 * @property int $order_id
 * @property int $order_item_id
 * @property int|null $appointment_id
 * @property int|null $part_order_id
 * @property int|null $assigned_user_id
 * @property string $contact_name
 * @property string $contact_phone
 * @property string|null $contact_email
 * @property string $fault_type_key
 * @property string $description
 * @property string $warranty_result
 * @property string $status
 */
#[Fillable(['user_id', 'order_id', 'order_item_id', 'contact_name', 'contact_phone', 'contact_email', 'fault_type_key', 'description', 'warranty_result', 'status', 'version', 'closed_at', 'appointment_id', 'part_order_id', 'assigned_user_id', 'warranty_registration_id', 'paid_work_amount_minor', 'paid_work_currency', 'paid_work_description', 'paid_work_offered_at', 'paid_work_decision', 'paid_work_decided_at', 'paid_work_decided_by', 'paid_work_decision_note'])]
final class ServiceRequest extends Model
{
    use HasPublicId;
}
