@php
    $keys = auth()->user()?->can('update_critical_settings') ? app(\App\Services\Settings\SettingsKeyHealth::class)->undecryptable() : [];
    $fields = array_map(static fn (string $key): string => (string) __('settings_fields.'.$key), $keys);
@endphp
@if ($keys !== [])
    <x-filament::callout
        color="danger"
        icon="heroicon-o-key"
        :heading="__('settings_rules.undecryptable_title')"
        :description="__('settings_rules.undecryptable_body', ['fields' => implode(', ', $fields)])"
    />
@endif
