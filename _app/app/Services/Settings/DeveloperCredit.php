<?php

declare(strict_types=1);

namespace App\Services\Settings;

use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Settings\GeneralSettings;

/**
 * The developer credit (name and address) belongs to the developer: no role, super administrator included, changes it from the
 * panel or an import; only the developer's own code or migration does (CK-025). The form shows it locked, the save and the import
 * skip it (SettingsLocks), and a submitted value that differs from the stored one is recorded as a refused attempt.
 */
final readonly class DeveloperCredit
{
    /**
     * @var list<string>
     */
    public const array KEYS = ['general.developer_name', 'general.developer_url'];

    public function __construct(private AuditLogger $audit) {}

    public static function isCredit(string $key): bool
    {
        return in_array($key, self::KEYS, true);
    }

    /**
     * Records every credit value in the submitted form state that differs from the stored one. The state of a locked field is
     * never written, so this only leaves a trace of a forged request.
     *
     * @param  array<array-key, mixed>  $state  the form state of the settings group
     */
    public function auditAttempt(string $group, array $state, ?User $actor): void
    {
        $general = app(GeneralSettings::class);

        foreach (self::KEYS as $key) {
            [$keyGroup, $name] = explode('.', $key, 2);

            if ($keyGroup !== $group || ! array_key_exists($name, $state) || (is_scalar($state[$name]) && (string) $state[$name] === (string) $general->{$name})) {
                continue;
            }

            $this->audit->record('settings', 'developer_credit_change_refused', 'A change of the developer credit was refused', ['key' => $key], null, $actor);
        }
    }

    /**
     * Records the credit values an import file carried that differ from the stored ones; the importer skips them either way.
     *
     * @param  array<array-key, mixed>  $values  the group's values from the import file
     */
    public function auditImportAttempt(string $group, array $values, ?User $actor): void
    {
        $this->auditAttempt($group, $values, $actor);
    }
}
