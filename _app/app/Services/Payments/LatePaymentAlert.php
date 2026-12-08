<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Contracts\StaffInbox;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Enums\CaptureMismatch;
use App\Enums\StaffRole;
use App\Models\Order;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\MinorUnits;
use Throwable;

/**
 * Tells the operator about a capture that could not pay its order (ODM-25): a panel notification to the staff who may process
 * refunds and an audit record. The caller sends it once per capture; it never carries card data (MSF-41).
 */
final readonly class LatePaymentAlert
{
    public const string AUDIT_LOG = 'payments';

    public const string AUDIT_EVENT = 'capture_compensation';

    private const string PERMISSION = 'process_refund';

    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  string  $refundState  succeeded, failed, unknown, processing or manual (no provider API to refund through)
     */
    public function send(Order $order, int $captureOperationId, int $amountMinor, CaptureMismatch $cause, string $refundState, ?string $refundPublicId): void
    {
        $this->audit->record(self::AUDIT_LOG, self::AUDIT_EVENT, 'Capture could not pay its order; compensation opened', [
            'order' => $order->order_number,
            'capture_operation_id' => $captureOperationId,
            'amount_minor' => $amountMinor,
            'currency_code' => $order->currency_code,
            'cause' => $cause->value,
            'refund' => $refundPublicId,
            'refund_state' => $refundState,
        ], $order);

        $replace = ['order' => $order->order_number, 'amount' => MinorUnits::format($amountMinor).' '.$order->currency_code];
        $notice = new StaffNotice(
            (string) __('late_payment.alert.'.$refundState, $replace),
            $refundState === 'succeeded' ? StaffNoticeLevel::Warning : StaffNoticeLevel::Danger,
            (string) __('late_payment.cause.'.$cause->value, $replace),
        );

        foreach (User::query()->whereHas('roles', static fn ($roles) => $roles->whereIn('name', StaffRole::names()))->get() as $user) {
            if (! $user->can(self::PERMISSION)) {
                continue;
            }

            try {
                app(StaffInbox::class)->deliver($user, $notice);
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }
}
