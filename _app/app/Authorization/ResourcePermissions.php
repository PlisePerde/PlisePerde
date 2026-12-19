<?php

declare(strict_types=1);

namespace App\Authorization;

use App\Enums\StaffRole;

/**
 * Resource access levels of docs/06-panels/roles-permissions.md §3.1 turned into Shield permission names
 * ("Action:Subject"). T = full, D = list/view/edit, G = view only. The super admin passes through the gate.
 */
final class ResourcePermissions
{
    private const string FULL = 'T';

    private const string EDIT = 'D';

    private const string VIEW = 'G';

    /** @var array<string, list<string>> level => actions */
    private const array ACTIONS = [
        self::FULL => ['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny', 'Restore', 'RestoreAny', 'ForceDelete', 'ForceDeleteAny', 'Replicate', 'Reorder'],
        self::EDIT => ['ViewAny', 'View', 'Update'],
        self::VIEW => ['ViewAny', 'View'],
    ];

    /**
     * Subject => role => level. Subjects are the model basenames used in the policies.
     *
     * @var array<string, array<string, string>>
     */
    private const array MATRIX = [
        'Product' => [
            'admin' => self::FULL, 'sales' => self::VIEW, 'workshop' => self::VIEW, 'accounting' => self::VIEW, 'content_editor' => self::EDIT,
        ],
        'Order' => [
            'admin' => self::FULL, 'sales' => self::EDIT, 'workshop' => self::VIEW, 'accounting' => self::VIEW,
        ],
        'BankTransferPayment' => [
            'admin' => self::EDIT, 'sales' => self::VIEW, 'accounting' => self::EDIT,
        ],
        'PrivacyRequest' => [
            'admin' => self::EDIT,
        ],
        'MaterialShortage' => [
            'admin' => self::EDIT, 'sales' => self::VIEW, 'workshop' => self::EDIT,
        ],
        'Shipment' => [
            'admin' => self::EDIT, 'sales' => self::EDIT, 'workshop' => self::EDIT, 'accounting' => self::VIEW,
        ],
        'ProductionJob' => [
            'admin' => self::EDIT, 'sales' => self::VIEW, 'workshop' => self::EDIT,
        ],
        'Material' => [
            'admin' => self::FULL, 'sales' => self::VIEW, 'workshop' => self::FULL, 'accounting' => self::VIEW,
        ],
        'InventoryMovement' => [
            'admin' => self::FULL, 'sales' => self::VIEW, 'workshop' => self::FULL, 'accounting' => self::VIEW,
        ],
        'BackInStockSubscription' => [
            'admin' => self::VIEW, 'sales' => self::VIEW,
        ],
        'NewsletterSubscriber' => [
            'admin' => self::VIEW, 'content_editor' => self::VIEW,
        ],
        'StockAlert' => [
            'admin' => self::FULL, 'sales' => self::VIEW, 'workshop' => self::EDIT,
        ],
        'BillOfMaterial' => [
            'admin' => self::FULL, 'workshop' => self::FULL,
        ],
        'WarrantyPolicy' => [
            'admin' => self::FULL, 'sales' => self::VIEW,
        ],
        'ServiceRequest' => [
            'admin' => self::FULL, 'sales' => self::EDIT, 'workshop' => self::VIEW,
        ],
        'Invoice' => [
            'admin' => self::VIEW, 'sales' => self::VIEW, 'accounting' => self::FULL,
        ],
        'SalesReport' => [
            'admin' => self::VIEW, 'sales' => self::VIEW, 'accounting' => self::VIEW,
        ],
        'CampaignReport' => [
            'admin' => self::VIEW, 'sales' => self::VIEW, 'accounting' => self::VIEW,
        ],
        'AbandonedCartReport' => [
            'admin' => self::VIEW, 'sales' => self::VIEW, 'accounting' => self::VIEW,
        ],
        'Post' => [
            'admin' => self::FULL, 'content_editor' => self::FULL,
        ],
        'Page' => [
            'admin' => self::FULL, 'content_editor' => self::FULL,
        ],
        'Media' => [
            'admin' => self::FULL, 'content_editor' => self::FULL,
        ],
        'Banner' => [
            'admin' => self::FULL, 'content_editor' => self::FULL,
        ],
        'Video' => [
            'admin' => self::FULL, 'content_editor' => self::FULL,
        ],
        'Colour' => [
            'admin' => self::FULL, 'content_editor' => self::FULL,
        ],
        'ColourSeries' => [
            'admin' => self::FULL, 'content_editor' => self::FULL,
        ],
        'Faq' => [
            'admin' => self::FULL, 'content_editor' => self::FULL,
        ],
        'Menu' => [
            'admin' => self::FULL, 'content_editor' => self::FULL,
        ],
        'LegalDocument' => [
            'admin' => self::FULL, 'content_editor' => self::EDIT,
        ],
        'ContactMessage' => [
            'admin' => self::FULL, 'sales' => self::EDIT,
        ],
        'DealerApplication' => [
            'admin' => self::FULL, 'sales' => self::EDIT,
        ],
        'CustomerGroup' => [
            'admin' => self::FULL, 'sales' => self::VIEW, 'accounting' => self::VIEW,
        ],
        'Customer' => [
            'admin' => self::FULL, 'sales' => self::EDIT, 'accounting' => self::VIEW,
        ],
        'Review' => [
            'admin' => self::FULL, 'sales' => self::EDIT, 'content_editor' => self::EDIT,
        ],
        'SeoReport' => [
            'admin' => self::VIEW, 'content_editor' => self::VIEW,
        ],
        'SeoRoutes' => [
            'admin' => self::EDIT, 'content_editor' => self::EDIT,
        ],
        'ProductQuestion' => [
            'admin' => self::FULL, 'sales' => self::EDIT, 'content_editor' => self::EDIT,
        ],
        'FaqQuestion' => [
            'admin' => self::FULL, 'sales' => self::EDIT, 'content_editor' => self::EDIT,
        ],
        'StoreReview' => [
            'admin' => self::FULL, 'sales' => self::EDIT, 'content_editor' => self::EDIT,
        ],
        'Document' => [
            'admin' => self::FULL, 'sales' => self::EDIT, 'workshop' => self::VIEW, 'accounting' => self::VIEW,
        ],
        'Redirect' => [
            'admin' => self::FULL, 'content_editor' => self::FULL,
        ],
        'NotFoundHit' => [
            'admin' => self::FULL, 'content_editor' => self::FULL,
        ],
        // Short campaign links, the only face of the slug table in the panel.
        'Slug' => [
            'admin' => self::FULL, 'content_editor' => self::FULL,
        ],
        'AddressReport' => [
            'admin' => self::VIEW, 'content_editor' => self::VIEW,
        ],
        'TextOverride' => [
            'admin' => self::FULL, 'content_editor' => self::FULL,
        ],
        'SearchSynonymGroup' => [
            'admin' => self::FULL, 'content_editor' => self::FULL,
        ],
        'SearchAnalytics' => [
            'admin' => self::FULL, 'content_editor' => self::VIEW,
        ],
        'WebVitalsReport' => [
            'admin' => self::VIEW,
        ],
        'MarginReport' => [
            'admin' => self::VIEW, 'accounting' => self::VIEW,
        ],
        'Appointment' => [
            'admin' => self::FULL, 'sales' => self::EDIT, 'workshop' => self::VIEW,
        ],
        'AppointmentCalendar' => [
            'admin' => self::EDIT, 'sales' => self::EDIT,
        ],
        'AppointmentReport' => [
            'admin' => self::VIEW, 'sales' => self::VIEW,
        ],
        'InstallationTask' => [
            'admin' => self::EDIT, 'installer' => self::EDIT,
        ],
        'StockCountSession' => [
            'admin' => self::FULL, 'sales' => self::VIEW, 'workshop' => self::FULL, 'accounting' => self::VIEW,
        ],
        'QualityChecklistItem' => [
            'admin' => self::FULL, 'workshop' => self::EDIT,
        ],
        'InstallationChecklistItem' => [
            'admin' => self::FULL,
        ],
        'InstallationTeam' => [
            'admin' => self::FULL, 'sales' => self::VIEW,
        ],
        'Locale' => [
            'admin' => self::FULL,
        ],
        'Holiday' => [
            'admin' => self::FULL, 'sales' => self::VIEW, 'workshop' => self::EDIT,
        ],
        'ProductionCapacity' => [
            'admin' => self::FULL, 'sales' => self::VIEW, 'workshop' => self::EDIT,
        ],
        'Automation' => [
            'admin' => self::EDIT,
        ],
        'NotificationTemplate' => [
            'admin' => self::EDIT, 'content_editor' => self::EDIT,
        ],
        'IysSyncJob' => [
            'admin' => self::VIEW, 'sales' => self::VIEW,
        ],
        'ReconciliationFinding' => [
            'admin' => self::EDIT, 'accounting' => self::VIEW,
        ],
        'MessageLog' => [
            'admin' => self::VIEW, 'sales' => self::VIEW,
        ],
        'FailedJob' => [
            'admin' => self::EDIT,
        ],
        'SuppressedAddress' => [
            'admin' => self::FULL,
        ],
        'Zone' => [
            'admin' => self::EDIT,
        ],
        'TaxClass' => [
            'admin' => self::EDIT, 'accounting' => self::EDIT,
        ],
        'FxRate' => [
            'admin' => self::EDIT, 'accounting' => self::VIEW,
        ],
        'ShippingCarrier' => [
            'admin' => self::EDIT,
        ],
        'Supplier' => [
            'admin' => self::FULL, 'workshop' => self::VIEW, 'accounting' => self::EDIT,
        ],
        'PurchaseOrder' => [
            'admin' => self::FULL, 'workshop' => self::EDIT, 'accounting' => self::EDIT,
        ],
        // Workshop receives and inspects only; accounting refunds and closes only (decide_return / inspect_return guard the rest).
        'ReturnRequest' => [
            'admin' => self::EDIT, 'sales' => self::EDIT, 'accounting' => self::EDIT, 'workshop' => self::EDIT,
        ],
        'Promotion' => [
            'admin' => self::FULL, 'sales' => self::VIEW, 'accounting' => self::VIEW,
        ],
        'Segment' => [
            'admin' => self::FULL, 'sales' => self::VIEW,
        ],
        'Offer' => [
            'admin' => self::FULL, 'sales' => self::VIEW, 'accounting' => self::VIEW,
        ],
        'Category' => [
            'admin' => self::FULL, 'sales' => self::VIEW, 'content_editor' => self::EDIT,
        ],
        'OptionGroup' => [
            'admin' => self::FULL, 'sales' => self::VIEW, 'workshop' => self::VIEW,
        ],
        'Option' => [
            'admin' => self::FULL, 'sales' => self::VIEW, 'workshop' => self::VIEW,
        ],
        // Dashboard widgets (docs/06-panels/blueprints/admin-dashboard-widgets.md §10): permission `View:{Class}`; BackupHealthWidget uses `manage_backups` instead.
        'SalesSummaryWidget' => [
            'admin' => self::VIEW, 'sales' => self::VIEW, 'accounting' => self::VIEW,
        ],
        'SalesTrendChartWidget' => [
            'admin' => self::VIEW, 'sales' => self::VIEW, 'accounting' => self::VIEW,
        ],
        'PendingOrdersWidget' => [
            'admin' => self::VIEW, 'sales' => self::VIEW, 'workshop' => self::VIEW, 'accounting' => self::VIEW,
        ],
        'PendingBankTransfersWidget' => [
            'admin' => self::VIEW, 'sales' => self::VIEW, 'accounting' => self::VIEW,
        ],
        'TodayProductionWidget' => [
            'admin' => self::VIEW, 'sales' => self::VIEW, 'workshop' => self::VIEW,
        ],
        'LowStockWidget' => [
            'admin' => self::VIEW, 'sales' => self::VIEW, 'workshop' => self::VIEW,
        ],
        'UpcomingAppointmentsWidget' => [
            'admin' => self::VIEW, 'sales' => self::VIEW, 'workshop' => self::VIEW,
        ],
        // The screen itself asks for `approve_bank_transfer`; the same two roles hold both.
        'BankStatementLine' => [
            'admin' => self::VIEW, 'accounting' => self::VIEW,
        ],
        'DeliveryPerformanceWidget' => [
            'admin' => self::VIEW, 'sales' => self::VIEW, 'workshop' => self::VIEW,
        ],
        'DeliveryPromiseWidget' => [
            'admin' => self::VIEW, 'sales' => self::VIEW, 'workshop' => self::VIEW,
        ],
        'WorkQueueWidget' => [
            'admin' => self::VIEW, 'sales' => self::VIEW, 'workshop' => self::VIEW, 'accounting' => self::VIEW, 'content_editor' => self::VIEW,
        ],
        'ModerationQueueWidget' => [
            'admin' => self::VIEW, 'sales' => self::VIEW, 'content_editor' => self::VIEW,
        ],
        'SmsBalanceWidget' => [
            'admin' => self::VIEW, 'accounting' => self::VIEW,
        ],
        'FxRateStatusWidget' => [
            'admin' => self::VIEW, 'accounting' => self::VIEW,
        ],
        'TopNotFoundWidget' => [
            'admin' => self::VIEW, 'content_editor' => self::VIEW,
        ],
        'SystemHealthWidget' => [
            'admin' => self::VIEW,
        ],
        'PeriodicTasksWidget' => [
            'admin' => self::VIEW,
        ],
        'MonthlyMeasurementWidget' => [
            'admin' => self::VIEW,
        ],
        'ServiceAreaWidget' => [
            'admin' => self::VIEW,
        ],
        'AbandonedCartRecoveryWidget' => [
            'admin' => self::VIEW, 'sales' => self::VIEW, 'accounting' => self::VIEW,
        ],
        'OrderStatusChartWidget' => [
            'admin' => self::VIEW, 'sales' => self::VIEW, 'workshop' => self::VIEW, 'accounting' => self::VIEW,
        ],
        'NewCustomersChartWidget' => [
            'admin' => self::VIEW, 'sales' => self::VIEW,
        ],
        'CriticalStockChartWidget' => [
            'admin' => self::VIEW, 'sales' => self::VIEW, 'workshop' => self::VIEW,
        ],
        'ProductionLoadChartWidget' => [
            'admin' => self::VIEW, 'sales' => self::VIEW, 'workshop' => self::VIEW,
        ],
        'PendingCollectionChartWidget' => [
            'admin' => self::VIEW, 'sales' => self::VIEW, 'accounting' => self::VIEW,
        ],
        'ReviewRatingChartWidget' => [
            'admin' => self::VIEW, 'sales' => self::VIEW, 'content_editor' => self::VIEW,
        ],
        'AppointmentLoadChartWidget' => [
            'admin' => self::VIEW, 'sales' => self::VIEW, 'workshop' => self::VIEW,
        ],
    ];

    /**
     * @return list<string> the subjects the matrix grants to some role; any other subject is the super admin's alone
     */
    public static function subjects(): array
    {
        return array_keys(self::MATRIX);
    }

    /**
     * @return list<string> every role key the matrix names, which must all be StaffRole values (a typo would silently grant nothing)
     */
    public static function roleKeys(): array
    {
        return array_values(array_unique(array_merge(...array_map(array_keys(...), array_values(self::MATRIX)))));
    }

    /**
     * @return list<string> every permission name of every subject
     */
    public static function all(): array
    {
        $names = [];

        foreach (array_keys(self::MATRIX) as $subject) {
            foreach (self::ACTIONS[self::FULL] as $action) {
                $names[] = $action.':'.$subject;
            }
        }

        return $names;
    }

    /**
     * @return list<string>
     */
    public static function forRole(StaffRole $role): array
    {
        $names = [];

        foreach (self::MATRIX as $subject => $levels) {
            foreach (self::ACTIONS[$levels[$role->value] ?? ''] ?? [] as $action) {
                $names[] = $action.':'.$subject;
            }
        }

        return $names;
    }
}
