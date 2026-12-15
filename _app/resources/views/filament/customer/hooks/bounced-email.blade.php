@if (app(\App\Services\Messaging\BouncedAddress::class)->isBounced(auth()->user()?->email))
    <x-filament::callout color="warning" icon="heroicon-o-envelope">
        <x-slot name="heading">{{ __('notice_mail.bounced.title') }}</x-slot>
        <x-slot name="description">{{ __('notice_mail.bounced.body') }}</x-slot>
        <x-slot name="footer">
            <x-filament::link :href="\App\Filament\Customer\Pages\Profile::getUrl(panel: 'customer')">{{ __('notice_mail.bounced.link') }}</x-filament::link>
        </x-slot>
    </x-filament::callout>
@endif
