<?php

declare(strict_types=1);

namespace App\Authorization;

use App\Enums\StaffRole;

/**
 * Which roles may edit which settings group (union of the "Düzenleyen" column in docs/06-panels/settings-reference.md).
 * Key-level limits (payment credentials, security) are enforced on the settings pages with update_critical_settings (SET-07).
 */
final class SettingsGroupEditors
{
    /**
     * @var array<string, list<StaffRole>>
     */
    private const array EDITORS = [
        'general' => [StaffRole::SuperAdmin, StaffRole::Admin, StaffRole::ContentEditor],
        'contact' => [StaffRole::SuperAdmin, StaffRole::Admin, StaffRole::ContentEditor],
        'regions' => [StaffRole::SuperAdmin, StaffRole::Accounting],
        'tax' => [StaffRole::SuperAdmin, StaffRole::Accounting],
        'payments' => [StaffRole::SuperAdmin, StaffRole::Accounting],
        'shipping' => [StaffRole::SuperAdmin, StaffRole::Admin],
        'services' => [StaffRole::SuperAdmin, StaffRole::Admin],
        'seo' => [StaffRole::SuperAdmin, StaffRole::Admin, StaffRole::ContentEditor],
        'ai_bots' => [StaffRole::SuperAdmin, StaffRole::Admin],
        'integrations' => [StaffRole::SuperAdmin, StaffRole::Admin, StaffRole::Accounting, StaffRole::ContentEditor],
        'messaging' => [StaffRole::SuperAdmin, StaffRole::Admin],
        'automations' => [StaffRole::SuperAdmin, StaffRole::Admin, StaffRole::Accounting],
        'appearance' => [StaffRole::SuperAdmin, StaffRole::Admin, StaffRole::ContentEditor],
        'security' => [StaffRole::SuperAdmin],
        'backup' => [StaffRole::SuperAdmin],
        'maintenance' => [StaffRole::SuperAdmin, StaffRole::Admin],
        'legal' => [StaffRole::SuperAdmin, StaffRole::Accounting],
        'catalog' => [StaffRole::SuperAdmin, StaffRole::Admin],
        'cart' => [StaffRole::SuperAdmin],
        'checkout' => [StaffRole::SuperAdmin],
        'pricing' => [StaffRole::SuperAdmin],
        'orders' => [StaffRole::SuperAdmin],
        'inventory' => [StaffRole::SuperAdmin],
        'production' => [StaffRole::SuperAdmin, StaffRole::Admin],
        'purchasing' => [StaffRole::SuperAdmin, StaffRole::Accounting],
        'documents' => [StaffRole::SuperAdmin],
        'returns' => [StaffRole::SuperAdmin, StaffRole::Admin],
        'reviews' => [StaffRole::SuperAdmin, StaffRole::Admin],
        'search' => [StaffRole::SuperAdmin, StaffRole::Admin],
        'retention' => [StaffRole::SuperAdmin],
    ];

    /**
     * Fields of a group that fewer roles may edit than the group as a whole ("Düzenleyen" column per key); `*` covers the rest of the group.
     * A group not listed here is edited by all of its editors (TD-052, TD-192).
     *
     * @var array<string, array<string, list<StaffRole>>>
     */
    private const array FIELD_EDITORS = [
        'integrations' => [
            '*' => [StaffRole::SuperAdmin, StaffRole::Admin],
            'social_profiles' => [StaffRole::SuperAdmin, StaffRole::Admin, StaffRole::ContentEditor],
            'social_order' => [StaffRole::SuperAdmin, StaffRole::Admin, StaffRole::ContentEditor],
            'e_invoice_driver' => [StaffRole::SuperAdmin, StaffRole::Accounting],
            'e_invoice_credentials' => [StaffRole::SuperAdmin, StaffRole::Accounting],
        ],
    ];

    /**
     * @return list<StaffRole>|null the roles that may edit the one field; null when the group's editors all may
     */
    public static function fieldEditors(string $group, string $name): ?array
    {
        return self::FIELD_EDITORS[$group][$name] ?? self::FIELD_EDITORS[$group]['*'] ?? null;
    }

    /**
     * @return list<string>
     */
    public static function groups(): array
    {
        return array_keys(self::EDITORS);
    }

    /**
     * @return list<StaffRole>
     */
    public static function editors(string $group): array
    {
        return self::EDITORS[$group] ?? [StaffRole::SuperAdmin];
    }
}
