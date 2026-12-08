<?php

declare(strict_types=1);

namespace App\Authorization;

use App\Enums\StaffRole;

/**
 * The hard limits of the workshop and installer roles (PER-04, PER-05, PER-08, ADM-13): these roles never hold a permission that
 * shows prices, costs, money or customer data, whatever the role screen or another assignment says. Another need gets another role.
 */
final class RoleCeiling
{
    /** Money, price and customer-data permissions that neither restricted role may hold. */
    private const array SHARED_PERMISSIONS = [
        'view_prices', 'view_costs', 'view_personal_data', 'edit_prices', 'bulk_update_prices', 'process_refund', 'retry_iys_sync', 'cancel_stock_subscription',
        'approve_bank_transfer', 'record_cash_collection', 'confirm_cash_on_delivery', 'cancel_order',
        'cancel_order_after_production', 'export_data', 'view_activity_log', 'manage_backups', 'update_critical_settings',
        'manage_consent', 'resolve_return_without_pickup', 'moderate_reviews', 'publish_legal_page', 'record_legal_approval',
    ];

    /** Resources and widgets whose screens carry prices or customer data and gate no single field. */
    private const array SHARED_SUBJECTS = [
        'Customer', 'CustomerGroup', 'Segment', 'Invoice', 'BankTransferPayment', 'BankStatementLine', 'DealerApplication', 'ContactMessage',
        'PrivacyRequest', 'MessageLog', 'SuppressedAddress', 'PriceMatrix', 'Promotion', 'Offer', 'MarginReport',
        'SalesReport', 'CampaignReport', 'AbandonedCartReport', 'SalesSummaryWidget', 'SalesTrendChartWidget', 'NewCustomersChartWidget', 'PendingCollectionChartWidget',
        'PendingBankTransfersWidget', 'AbandonedCartRecoveryWidget', 'User', 'Role', 'Activity', 'BackInStockSubscription',
        'NewsletterSubscriber',
    ];

    /** The workshop works on any order but only reads it; the field gates hide money and people on that screen. */
    private const array WORKSHOP_READ_ONLY_SUBJECTS = ['Order'];

    private const array WORKSHOP_PERMISSIONS = ['view_assigned_personal_data'];

    /** The installer sees the visits of the own team only, never the order list or other work queues (PER-05). */
    private const array INSTALLER_SUBJECTS = ['Order', 'ServiceRequest', 'ProductionJob', 'Shipment', 'AppointmentCalendar', 'AppointmentReport'];

    private const array READ_ACTIONS = ['ViewAny', 'View'];

    private const string SETTINGS_PREFIX = 'manage_settings_';

    /**
     * @return list<StaffRole>
     */
    public static function restrictedRoles(): array
    {
        return [StaffRole::Workshop, StaffRole::Installer];
    }

    public static function isRestricted(string $roleName): bool
    {
        $role = StaffRole::tryFrom($roleName);

        return $role !== null && in_array($role, self::restrictedRoles(), true);
    }

    public static function forbids(StaffRole $role, string $permission): bool
    {
        if (! in_array($role, self::restrictedRoles(), true)) {
            return false;
        }

        if (in_array($permission, self::SHARED_PERMISSIONS, true) || str_starts_with($permission, self::SETTINGS_PREFIX)) {
            return true;
        }

        if ($role === StaffRole::Workshop && in_array($permission, self::WORKSHOP_PERMISSIONS, true)) {
            return true;
        }

        [$action, $subject] = array_pad(explode(':', $permission, 2), 2, null);

        if ($subject === null) {
            return false;
        }

        return in_array($subject, self::SHARED_SUBJECTS, true)
            || ($role === StaffRole::Installer && in_array($subject, self::INSTALLER_SUBJECTS, true))
            || ($role === StaffRole::Workshop && in_array($subject, self::WORKSHOP_READ_ONLY_SUBJECTS, true) && ! in_array($action, self::READ_ACTIONS, true));
    }

    /**
     * @param  list<string>  $permissions
     * @return list<string> the permissions of the list that the role may never hold
     */
    public static function violations(string $roleName, array $permissions): array
    {
        $role = StaffRole::tryFrom($roleName);

        return $role === null ? [] : array_values(array_filter($permissions, static fn (string $permission): bool => self::forbids($role, $permission)));
    }

    /**
     * A restricted role is held alone: any second role would lift its limits through the union of permissions.
     *
     * @param  list<string>  $roleNames
     */
    public static function combinationAllowed(array $roleNames): bool
    {
        return count(array_unique($roleNames)) < 2 || ! array_any($roleNames, self::isRestricted(...));
    }
}
