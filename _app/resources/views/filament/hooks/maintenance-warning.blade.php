@if (app(\App\Settings\MaintenanceSettings::class)->enabled)
    <x-filament::callout color="danger" icon="heroicon-o-wrench-screwdriver" :heading="__('order_ops.maintenance.heading')" :description="__('order_ops.maintenance.body')">
        @if (\App\Filament\Pages\Settings\MaintenanceSettingsPage::canAccess())
            <x-slot name="footer">
                <x-filament::link :href="\App\Filament\Pages\Settings\MaintenanceSettingsPage::getUrl()">{{ __('order_ops.maintenance.link') }}</x-filament::link>
            </x-slot>
        @endif
    </x-filament::callout>
@endif
