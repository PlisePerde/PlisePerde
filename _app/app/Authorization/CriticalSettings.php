<?php

declare(strict_types=1);

namespace App\Authorization;

/**
 * Settings whose change needs the update_critical_settings permission and a confirmation (SET-07).
 */
final class CriticalSettings
{
    /** Whole groups. */
    private const array GROUPS = ['tax', 'legal'];

    /** Single keys as "group.name". */
    private const array KEYS = [
        'security.admin_path',
        // Leaving a language out closes its pages to search engines.
        'seo.indexable_locales',
        'security.mfa_required_roles',
        'general.site_url',
        'integrations.e_invoice_driver',
        'maintenance.enabled',
        // Secrets of the integrations group that settings-reference.md leaves to the super admin ("SY"); the public identifiers
        // of analytics tags (GA4, GTM, Meta pixel) stay editable by the roles of the group.
        'integrations.meta_capi_access_token',
        'integrations.instagram_access_token',
        'integrations.merchant_api_credentials',
        'integrations.merchant_feed_basic_auth',
        'integrations.e_invoice_credentials',
        'integrations.tcmb_evds_api_key',
        'integrations.ai_api_key',
    ];

    /**
     * @param  array<int, string>  $encryptedNames  encrypted properties of the group (provider credentials and similar)
     */
    public static function isCritical(string $group, string $name, array $encryptedNames = []): bool
    {
        // Every secret is a super admin matter ("SY" in settings-reference.md), whatever roles may edit the rest of its group.
        return in_array($group, self::GROUPS, true) || in_array($group.'.'.$name, self::KEYS, true) || in_array($name, $encryptedNames, true);
    }

    /**
     * Payment provider credentials (the encrypted keys of the payments group): the super admin alone changes them (PER-07, ROL-08).
     *
     * @param  array<int, string>  $encryptedNames  encrypted properties of the group
     */
    public static function isSuperAdminOnly(string $group, string $name, array $encryptedNames = []): bool
    {
        return $group === 'payments' && in_array($name, $encryptedNames, true);
    }

    /**
     * Groups that contain at least one critical key (used to decide whether saving asks for confirmation).
     *
     * @param  list<string>  $propertyNames
     * @param  array<int, string>  $encryptedNames
     */
    public static function groupHasCritical(string $group, array $propertyNames, array $encryptedNames = []): bool
    {
        return array_any($propertyNames, static fn (string $name): bool => self::isCritical($group, $name, $encryptedNames));
    }
}
