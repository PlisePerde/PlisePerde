<?php

declare(strict_types=1);

namespace App\Services\Settings;

/**
 * A fingerprint of what is stored for one settings group (AYR-14). A page keeps it from the moment it is opened and refuses
 * to save when it no longer matches, so a second administrator never silently overwrites the first. It is keyed with the
 * application key because it also covers the encrypted payloads and travels to the browser.
 */
final class SettingsVersion
{
    public function of(string $group): string
    {
        $rows = KeyTolerantSettingsRepository::configured()->rawPayloads($group);

        return hash_hmac('sha256', $group.'|'.json_encode($rows, JSON_THROW_ON_ERROR), config()->string('app.key'));
    }
}
