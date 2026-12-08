<?php

declare(strict_types=1);

namespace App\Authorization;

use App\Enums\StaffRole;
use ReflectionClass;
use Spatie\LaravelSettings\Settings;

/**
 * Non-resource permissions and their role matrix (docs/06-panels/roles-permissions.md §2 and §3.2).
 * Names are the logical names of the document; Shield formats them only for resource and page permissions.
 */
final class CustomPermissions
{
    private const string SETTINGS_PREFIX = 'manage_settings_';

    /**
     * @var array<string, list<StaffRole>> permission => roles besides the super admin
     */
    private const array MATRIX = [
        'view_prices' => [StaffRole::Admin, StaffRole::Sales, StaffRole::Accounting],
        // The priced sheet without the customer (documents.md §3): the cost and price check of the office and the accountant.
        'print_priced_anonymous_sheet' => [StaffRole::Admin, StaffRole::Accounting],
        'view_costs' => [StaffRole::Admin, StaffRole::Accounting],
        'view_personal_data' => [StaffRole::Admin, StaffRole::Sales, StaffRole::Accounting],
        'view_assigned_personal_data' => [StaffRole::Installer],
        'process_refund' => [StaffRole::Admin, StaffRole::Accounting],
        'approve_bank_transfer' => [StaffRole::Admin, StaffRole::Accounting],
        'confirm_cash_on_delivery' => [StaffRole::Admin, StaffRole::Sales],
        'record_cash_collection' => [StaffRole::Admin, StaffRole::Accounting],
        'cancel_order' => [StaffRole::Admin, StaffRole::Sales],
        'change_order_status' => [StaffRole::Admin, StaffRole::Sales, StaffRole::Workshop, StaffRole::Installer],
        'bulk_update_prices' => [StaffRole::Admin],
        'export_data' => [StaffRole::Admin, StaffRole::Accounting],
        // Sends a report the İYS refused once more (IYS-12).
        'retry_iys_sync' => [StaffRole::Admin],
        // A customer who asks to be taken off a waiting list is taken off by the office.
        'cancel_stock_subscription' => [StaffRole::Admin, StaffRole::Sales],
        'moderate_reviews' => [StaffRole::Admin, StaffRole::Sales, StaffRole::ContentEditor],
        'publish_legal_page' => [StaffRole::Admin],
        'send_test_message' => [StaffRole::Admin, StaffRole::ContentEditor],
        'view_activity_log' => [StaffRole::Admin],
        'manage_backups' => [],
        'edit_prices' => [StaffRole::Admin],
        'cancel_order_after_production' => [StaffRole::Admin],
        'update_critical_settings' => [StaffRole::Accounting],
        'record_legal_approval' => [StaffRole::Admin],
        'manage_consent' => [StaffRole::Admin],
        'resolve_return_without_pickup' => [StaffRole::Admin],
        // The decision on a return belongs to the office; the physical receipt and inspection to the workshop (returns-warranty.md §7).
        'decide_return' => [StaffRole::Admin, StaffRole::Sales],
        'inspect_return' => [StaffRole::Admin, StaffRole::Workshop],
        'approve_over_receipt' => [StaffRole::Admin],
        'receive_without_po' => [StaffRole::Admin],
        'use_ai_content' => [StaffRole::Admin, StaffRole::ContentEditor],
        // Another person's generated texts, read only (BM-01).
        'view_all_ai_content' => [StaffRole::Admin],
        // Takes a finding of the SEO report out of the open count, with a reason (CA-03).
        'acknowledge_seo_findings' => [StaffRole::Admin, StaffRole::ContentEditor],
        'adjust_stock' => [StaffRole::Admin, StaffRole::Workshop],
        // Sees the booked quantities while a count is open and closes it; whoever only counts works blind (ADR 0321).
        'approve_stock_count' => [StaffRole::Admin],
        'manage_production_plan' => [StaffRole::Admin],
    ];

    /**
     * Every custom permission name, including one manage_settings_{group} per settings group.
     *
     * @return list<string>
     */
    public static function all(): array
    {
        return [...array_keys(self::MATRIX), ...array_map(
            static fn (string $group): string => self::SETTINGS_PREFIX.$group,
            self::settingsGroups(),
        )];
    }

    /**
     * Permissions a role receives. The super admin passes every check through the gate and needs no rows.
     *
     * @return list<string>
     */
    public static function forRole(StaffRole $role): array
    {
        $permissions = array_keys(array_filter(
            self::MATRIX,
            static fn (array $roles): bool => in_array($role, $roles, true),
        ));

        foreach (self::settingsGroups() as $group) {
            if (in_array($role, SettingsGroupEditors::editors($group), true)) {
                $permissions[] = self::SETTINGS_PREFIX.$group;
            }
        }

        return $permissions;
    }

    /**
     * @return list<string> settings group codes read from the settings classes
     */
    public static function settingsGroups(): array
    {
        static $memo = null;

        if ($memo !== null) {
            return $memo;
        }

        $groups = [];

        foreach (glob(app_path('Settings/*Settings.php')) ?: [] as $file) {
            $class = 'App\\Settings\\'.basename($file, '.php');

            // A helper that happens to match the file pattern (an abstract base, a trait, a value class) has no group and is skipped.
            if (is_subclass_of($class, Settings::class) && ! new ReflectionClass($class)->isAbstract()) {
                $groups[] = $class::group();
            }
        }

        sort($groups);

        return $memo = $groups;
    }
}
