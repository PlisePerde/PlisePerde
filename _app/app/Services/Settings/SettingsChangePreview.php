<?php

declare(strict_types=1);

namespace App\Services\Settings;

use App\Authorization\CriticalSettings;
use App\Enums\StaffRole;
use App\Models\Product;
use App\Settings\SecuritySettings;
use App\Settings\SeoSettings;
use Illuminate\Support\Facades\Lang;
use Spatie\LaravelSettings\Settings;
use Throwable;

/**
 * What the confirmation window of a critical save says (AYR-10, settings-system.md section 5): which critical fields change,
 * which caches are rebuilt, and the consequences that need their own sentence (new admin address, VAT figures of the catalogue).
 * The security group also lists old and new values; a secret is only ever named, never repeated.
 */
final readonly class SettingsChangePreview
{
    public function __construct(private SettingsFormBuilder $builder, private SettingsImpactMap $impact) {}

    /**
     * @param  array<class-string<Settings>, array<string, mixed>>  $submitted  settings class => form values
     * @return list<string>
     */
    public function lines(array $submitted): array
    {
        $fields = [];
        $caches = [];
        $notes = [];

        foreach ($submitted as $class => $values) {
            $group = $class::group();

            try {
                $changed = $this->builder->changedNames($class, $values);
            } catch (Throwable) {
                // A half-typed value cannot be compared; the save itself will refuse it with a field message.
                continue;
            }

            if ($changed === []) {
                continue;
            }

            foreach ($changed as $name) {
                if (CriticalSettings::isCritical($group, $name, $class::encrypted())) {
                    $fields[] = (string) __('settings_fields.'.$group.'.'.$name);
                }
            }

            $caches = [...$caches, ...$this->impact->cachesFor($group)];

            if ($group === 'security' && in_array('admin_path', $changed, true) && is_string($values['admin_path'] ?? null)) {
                $notes[] = (string) __('settings_flow.new_admin_address', ['url' => url($values['admin_path'])]);
            }

            if ($group === 'security' && in_array('mfa_required_roles', $changed, true)) {
                $notes = [...$notes, ...$this->removedMfaRoles($values['mfa_required_roles'] ?? [])];
            }

            if ($group === 'seo' && in_array('indexable_locales', $changed, true)) {
                $dropped = array_diff(app(SeoSettings::class)->indexable_locales, is_array($values['indexable_locales'] ?? null) ? $values['indexable_locales'] : []);

                if ($dropped !== []) {
                    $notes[] = (string) __('settings_flow.locales_dropped', ['locales' => implode(', ', array_map(strval(...), $dropped))]);
                }
            }

            if ($group === 'security') {
                // Every changed protection is read before it is confirmed, not only the ones marked critical.
                $notes = [...$notes, ...app(SettingsValueDiff::class)->lines($class, $changed, $values)];
            }

            if ($group === 'tax') {
                $notes[] = (string) __('settings_flow.tax_products', ['count' => Product::query()->count()]);
            }
        }

        $labels = array_map(
            static fn (string $cache): string => Lang::has('settings_flow.caches.'.$cache) ? (string) __('settings_flow.caches.'.$cache) : $cache,
            array_values(array_unique($caches)),
        );

        return array_values(array_filter([
            $fields === [] ? null : (string) __('settings_flow.critical_fields', ['fields' => implode(', ', $fields)]),
            $labels === [] ? null : (string) __('settings_flow.rebuilt', ['caches' => implode(', ', $labels)]),
            ...$notes,
        ]));
    }

    /**
     * Names the roles that stop needing a second factor, so the weakening is read before it is confirmed.
     *
     * @return list<string>
     */
    private function removedMfaRoles(mixed $submitted): array
    {
        $removed = array_diff(app(SecuritySettings::class)->mfa_required_roles, is_array($submitted) ? $submitted : []);
        $labels = array_filter(array_map(static fn (mixed $role): ?string => StaffRole::tryFrom((string) $role)?->label(), $removed));

        return $labels === [] ? [] : [(string) __('settings_flow.mfa_roles_removed', ['roles' => implode(', ', $labels)])];
    }
}
