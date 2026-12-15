@php
    $canFix = \App\Filament\Pages\Settings\LegalSettingsPage::canAccess() || \App\Filament\Pages\Settings\ContactSettingsPage::canAccess();
    $problems = $canFix ? app(\App\Services\Legal\CommercialInfo::class)->problems() : [];
    $closed = $canFix ? app(\App\Services\Legal\LegalAcceptances::class)->closedLocales() : [];
    $languageNames = app(\App\Services\Localization\Locales::class)->names();
    $closedNames = implode(', ', array_map(static fn (string $code): string => $languageNames[$code] ?? $code, $closed));
    $closedBody = __('admin.commercial_info.legal_closed_body', ['languages' => $closedNames]);
    $fields = array_map(static fn (string $key): string => (string) __('settings_fields.'.$key), $problems);
@endphp
@if ($problems !== [])
    <x-filament::callout
        color="danger"
        icon="heroicon-o-exclamation-triangle"
        :heading="__('admin.commercial_info.warning_title')"
        :description="__('admin.commercial_info.warning_body', ['fields' => implode(', ', $fields)])"
    >
        @if (\App\Filament\Pages\Settings\LegalSettingsPage::canAccess())
            <x-slot name="footer">
                <x-filament::link :href="\App\Filament\Pages\Settings\LegalSettingsPage::getUrl()">
                    {{ __('admin.commercial_info.warning_link') }}
                </x-filament::link>
            </x-slot>
        @endif
    </x-filament::callout>
@endif
@if ($closed !== [])
    <x-filament::callout
        color="warning"
        icon="heroicon-o-document-text"
        :heading="__('admin.commercial_info.legal_closed_title')"
        :description="$closedBody"
    >
        @if (\App\Filament\Pages\Settings\LegalSettingsPage::canAccess())
            <x-slot name="footer">
                <x-filament::link :href="\App\Filament\Pages\Settings\LegalSettingsPage::getUrl()">
                    {{ __('admin.commercial_info.warning_link') }}
                </x-filament::link>
            </x-slot>
        @endif
    </x-filament::callout>
@endif
