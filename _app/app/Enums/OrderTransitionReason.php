<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Why an order changed status: the `reason_code` of `order_status_history` (docs/04-database/schema/cart-orders.md). The history list
 * prints the translated label; staff pick one of adminChoices() when they move an order by hand.
 */
enum OrderTransitionReason: string
{
    case PaymentCaptured = 'payment_captured';
    case TransferApproved = 'transfer_approved';
    case CodConfirmed = 'cod_confirmed';
    case CodRefused = 'cod_refused';
    case PaymentExpired = 'payment_expired';
    case CustomerCancelled = 'customer_cancelled';
    case OrderCreated = 'order_created';
    case CustomerEdit = 'customer_edit';
    case ConsentWithdrawn = 'consent_withdrawn';
    case ZeroAmount = 'zero_amount';
    case Packed = 'packed';
    case ExchangeSettled = 'exchange_settled';
    case ProductionStarted = 'production_started';
    case ProductionCompleted = 'production_completed';
    case HandedToCarrier = 'handed_to_carrier';
    case CarrierDelivered = 'carrier_delivered';
    case HandedToInstallationTeam = 'handed_to_installation_team';
    case InstallationConfirmed = 'installation_confirmed';
    case AutoCompleted = 'auto_completed';
    case CustomerRequestApproved = 'customer_request_approved';
    case StockIssue = 'stock_issue';
    case FraudSuspected = 'fraud_suspected';
    case AdminManual = 'admin_manual';

    /**
     * The reasons staff may give for a manual move on the order page.
     *
     * @return list<self>
     */
    public static function adminChoices(): array
    {
        return [self::AdminManual, self::CustomerRequestApproved, self::StockIssue, self::FraudSuspected];
    }

    /**
     * The label of a stored code; a code this enum does not know (an older, imported or seeded row) is shown as "Other" rather than as
     * a raw machine key (TD-091, TD-114).
     */
    public static function label(string $code): string
    {
        if ($code === '') {
            return '';
        }

        return (string) __('admin.orders.reasons.'.(self::tryFrom($code) instanceof self ? $code : 'other'));
    }
}
