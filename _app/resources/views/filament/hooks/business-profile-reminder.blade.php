@if (\App\Filament\Pages\Settings\ContactSettingsPage::canAccess() && app(\App\Services\Seo\BusinessProfile\BusinessProfileReminder::class)->isPending())
    <x-filament::callout
        color="warning"
        icon="heroicon-o-map-pin"
        :heading="__('admin.business_profile.heading')"
        :description="__('admin.business_profile.body')"
    >
        <x-slot name="footer">
            <x-filament::link :href="\App\Filament\Pages\Settings\ContactSettingsPage::getUrl()">
                {{ __('admin.business_profile.link') }}
            </x-filament::link>
        </x-slot>
    </x-filament::callout>
@endif
