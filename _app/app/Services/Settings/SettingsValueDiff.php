<?php

declare(strict_types=1);

namespace App\Services\Settings;

use Illuminate\Support\Arr;
use Spatie\LaravelSettings\Settings;

/**
 * "Field: old → new" for every changed value that is not a secret (CU-03); a secret is only named.
 */
final readonly class SettingsValueDiff
{
    public function __construct(private SettingsFormBuilder $builder) {}

    /**
     * @param  class-string<Settings>  $class
     * @param  list<string>  $changed
     * @param  array<string, mixed>  $submitted
     * @return list<string>
     */
    public function lines(string $class, array $changed, array $submitted): array
    {
        $settings = app($class);

        return array_map(function (string $name) use ($class, $settings, $submitted): string {
            $label = (string) __('settings_fields.'.$class::group().'.'.$name);

            if (in_array($name, $class::encrypted(), true)) {
                return (string) __('settings_flow.secret_changed', ['field' => $label]);
            }

            return (string) __('settings_flow.value_changed', ['field' => $label, 'old' => $this->written($settings->{$name}), 'new' => $this->written($submitted[$name] ?? null)]);
        }, $changed);
    }

    private function written(mixed $value): string
    {
        if (in_array($value, [null, '', []], true)) {
            return (string) __('settings_flow.empty_value');
        }

        if (is_bool($value)) {
            return (string) __($value ? 'settings_flow.on' : 'settings_flow.off');
        }

        if (! is_array($value)) {
            return (string) $value;
        }

        if (array_is_list($value) && array_all($value, static fn (mixed $item): bool => is_scalar($item))) {
            return implode(', ', array_map(strval(...), $value));
        }

        // Nested limits read as "login.max=5".
        return implode(', ', array_map(static fn (string $key, mixed $item): string => $key.'='.(is_scalar($item) ? (string) $item : ''), array_keys(Arr::dot($value)), array_values(Arr::dot($value))));
    }
}
