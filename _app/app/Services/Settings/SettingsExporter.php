<?php

declare(strict_types=1);

namespace App\Services\Settings;

use App\Settings\GeneralSettings;

/**
 * Builds the brand-migration JSON (AYR-16, SET-10). Encrypted values never leave the system;
 * critical keys are skipped unless explicitly requested.
 */
final readonly class SettingsExporter
{
    public const int SCHEMA_VERSION = 1;

    /**
     * Keys skipped by default because a wrong value locks people out or breaks every URL (settings-system.md §8).
     */
    public const array CRITICAL_KEYS = ['security.admin_path', 'general.site_url'];

    public function __construct(private SettingsCatalog $catalog, private GeneralSettings $general) {}

    /**
     * @param  list<string>  $groups  Empty exports every group.
     * @return array{schema_version: int, exported_at: string, source_site_url: string, groups: array<string, array<string, mixed>>, omitted_encrypted: list<string>}
     */
    public function export(array $groups = [], bool $includeCritical = false): array
    {
        $exported = [];
        $omitted = [];

        foreach ($this->catalog->classesByGroup() as $group => $class) {
            if ($groups !== [] && ! in_array($group, $groups, true)) {
                continue;
            }

            foreach (app($class)->toArray() as $name => $value) {
                $key = $group.'.'.$name;

                if (in_array($name, $class::encrypted(), true)) {
                    $omitted[] = $key;

                    continue;
                }

                if (! $includeCritical && in_array($key, self::CRITICAL_KEYS, true)) {
                    continue;
                }

                $exported[$group][$name] = $value;
            }
        }

        return [
            'schema_version' => self::SCHEMA_VERSION,
            'exported_at' => now()->utc()->format('Y-m-d\TH:i:s\Z'),
            'source_site_url' => $this->general->site_url,
            'groups' => $exported,
            'omitted_encrypted' => $omitted,
        ];
    }
}
