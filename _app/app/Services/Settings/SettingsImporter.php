<?php

declare(strict_types=1);

namespace App\Services\Settings;

use App\Services\Audit\SettingsAuditScope;
use App\Services\Database\JsonDocument;
use App\Services\Routing\AdminPathValidator;
use App\Services\Routing\SiteUrl;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use ReflectionNamedType;
use ReflectionProperty;

/**
 * Applies a brand-migration JSON in one transaction after a dry-run report (settings-system.md §8).
 */
final readonly class SettingsImporter
{
    public function __construct(private SettingsCatalog $catalog, private AdminPathValidator $adminPaths, private SettingsFieldValidator $fields, private SettingsLocks $locks, private SettingsAuditScope $audit) {}

    /**
     * A file only carries the critical keys (`SettingsExporter::CRITICAL_KEYS`) when it was exported with them on purpose; they are
     * still checked: the admin path must pass the admin path rule and the site address must be an http(s) URL, or the file is invalid.
     *
     * @param  array<string, mixed>  $payload
     */
    public function plan(array $payload): SettingsImportReport
    {
        if (($payload['schema_version'] ?? null) !== SettingsExporter::SCHEMA_VERSION) {
            throw new InvalidArgumentException('Unsupported settings schema_version.');
        }

        $groups = $payload['groups'] ?? null;

        if (! is_array($groups)) {
            throw new InvalidArgumentException('The "groups" section is missing.');
        }

        $classes = $this->catalog->classesByGroup();
        $changes = [];
        $ignored = [];
        $invalid = [];

        $aliases = config()->array('settings_aliases');

        foreach ($groups as $group => $values) {
            if (! is_array($values)) {
                $invalid[(string) $group] = 'Group value must be an object.';

                continue;
            }

            foreach ($values as $name => $value) {
                $key = $group.'.'.$name;
                $class = $classes[$group] ?? null;

                if ($class === null || ! property_exists($class, (string) $name)) {
                    if (is_string($aliases[$key] ?? null)) {
                        $invalid[$key] = 'This is an old name; use '.$aliases[$key].'.';

                        continue;
                    }

                    $ignored[] = $key;

                    continue;
                }

                if (in_array($name, $class::encrypted(), true) || DeveloperCredit::isCredit($key)) {
                    if (DeveloperCredit::isCredit($key)) {
                        app(DeveloperCredit::class)->auditImportAttempt($group, [$name => $value], null);
                    }

                    $ignored[] = $key;

                    continue;
                }

                $reason = $this->typeError(new ReflectionProperty($class, (string) $name), $value) ?? $this->criticalError($key, $value) ?? $this->fieldError($key, $value);

                if ($reason !== null) {
                    $invalid[$key] = $reason;

                    continue;
                }

                $current = app($class)->{$name};

                if (! JsonDocument::same($current, $value)) {
                    if ($this->locks->isLocked($key)) {
                        $invalid[$key] = 'This setting is locked and cannot be imported.';

                        continue;
                    }

                    $changes[$key] = ['old' => $current, 'new' => $value];
                }
            }
        }

        return new SettingsImportReport($changes, $ignored, $invalid, $this->secretsToFill($payload['omitted_encrypted'] ?? []), $this->missingFiles($changes));
    }

    public function apply(SettingsImportReport $report): void
    {
        if (! $report->canApply()) {
            throw new InvalidArgumentException('The import contains invalid values; nothing was changed.');
        }

        $classes = $this->catalog->classesByGroup();
        $perGroup = [];

        foreach ($report->changes as $key => $change) {
            [$group, $name] = explode('.', $key, 2);
            $perGroup[$group][$name] = $change['new'];
        }

        DB::transaction(fn () => $this->audit->asImport(static function () use ($perGroup, $classes): void {
            foreach ($perGroup as $group => $values) {
                $settings = app($classes[$group]);
                $settings->fill($values);
                $settings->save();
            }
        }));
    }

    /**
     * The secrets the export left out that this installation has no value for yet: they must be typed in the panel.
     *
     * @return list<string>
     */
    private function secretsToFill(mixed $omitted): array
    {
        $classes = $this->catalog->classesByGroup();
        $missing = [];

        foreach (is_array($omitted) ? $omitted : [] as $key) {
            [$group, $name] = array_pad(explode('.', (string) $key, 2), 2, '');
            $class = $classes[$group] ?? null;

            if ($class !== null && in_array($name, $class::encrypted(), true) && blank(app($class)->{$name})) {
                $missing[] = (string) $key;
            }
        }

        return $missing;
    }

    /**
     * Imported file settings whose file is not on this installation's disk (only the reference travels).
     *
     * @param  array<string, array{old: mixed, new: mixed}>  $changes
     * @return array<string, string> key => path
     */
    private function missingFiles(array $changes): array
    {
        $disk = Storage::disk(config()->string('pwa.disk'));
        $missing = [];

        foreach ($changes as $key => $change) {
            $path = $change['new'];

            if (in_array($key, SettingsChoiceFields::BRAND_FILES, true) && is_string($path) && $path !== '' && preg_match('#^(https?:)?//#', $path) !== 1 && ! $disk->exists(ltrim((string) preg_replace('#^/?storage/#', '', $path), '/'))) {
                $missing[$key] = $path;
            }
        }

        return $missing;
    }

    private function criticalError(string $key, mixed $value): ?string
    {
        return match ($key) {
            'security.admin_path' => is_string($value) && $this->adminPaths->isValid($value) ? null : 'The admin path is not allowed.',
            'general.site_url' => is_string($value) && SiteUrl::isAcceptable($value) ? null : 'The site address must be an https URL.',
            default => null,
        };
    }

    private function fieldError(string $key, mixed $value): ?string
    {
        return $this->fields->isValid($key, $value) ? null : 'The value has the wrong format for this field.';
    }

    private function typeError(ReflectionProperty $property, mixed $value): ?string
    {
        $type = $property->getType();

        if (! $type instanceof ReflectionNamedType) {
            return null;
        }

        if ($value === null) {
            return $type->allowsNull() ? null : 'Null is not allowed.';
        }

        $matches = match ($type->getName()) {
            'int' => is_int($value),
            'string' => is_string($value),
            'bool' => is_bool($value),
            'array' => is_array($value),
            default => true,
        };

        return $matches ? null : 'Expected '.$type->getName().', got '.get_debug_type($value).'.';
    }
}
