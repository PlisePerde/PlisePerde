<?php

declare(strict_types=1);

namespace App\Listeners\Settings;

use App\Exceptions\InvalidSettingValueException;
use App\Services\Database\JsonDocument;
use App\Services\Settings\SettingsFieldValidator;
use Spatie\LaravelSettings\Events\SavingSettings;

/**
 * The second check of AYR-09: whatever path saves a settings class (panel, import, console, job), a changed value that breaks
 * its field rule is refused before anything is written. Unchanged stored values are left alone, so an old value never blocks
 * the save of another field. The admin path only has its format checked here: the reserved-name rule needs the old routes and
 * runs in the form and the import.
 */
final readonly class GuardSettingValues
{
    private const string ADMIN_PATH_FORMAT = '/^[A-Za-z0-9]+(-[A-Za-z0-9]+)*$/';

    public function __construct(private SettingsFieldValidator $validator) {}

    public function check(SavingSettings $event): void
    {
        $group = $event->settings::group();
        $invalid = [];

        foreach ($event->properties as $name => $value) {
            if (JsonDocument::same($event->originalValues?->get($name), $value)) {
                continue;
            }

            $key = $group.'.'.$name;
            $accepted = match (true) {
                $key === 'security.admin_path' => is_string($value) && preg_match(self::ADMIN_PATH_FORMAT, $value) === 1,
                is_int($value), is_string($value), $key === SettingsFieldValidator::SVG_UPLOAD_KEY, $key === SettingsFieldValidator::MFA_ROLES_KEY, $key === SettingsFieldValidator::RATE_LIMITS_KEY, $key === SettingsFieldValidator::BANK_ACCOUNTS_KEY, $key === SettingsFieldValidator::BACKUP_DESTINATIONS_KEY, $key === SettingsFieldValidator::INDEXABLE_LOCALES_KEY, $key === SettingsFieldValidator::ANNOUNCEMENT_KEY, $key === SettingsFieldValidator::ANNOUNCEMENT_LINK_KEY, $key === SettingsFieldValidator::HEADER_HIGHLIGHT_LINK_KEY => $this->validator->isValid($key, $value),
                default => true,
            };

            if (! $accepted) {
                $invalid[] = $key;
            }
        }

        if ($invalid !== []) {
            throw new InvalidSettingValueException($invalid);
        }
    }
}
