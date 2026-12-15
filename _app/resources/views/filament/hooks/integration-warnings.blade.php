@php
    $lines = app(\App\Filament\Support\IntegrationWarningLinks::class)->forCurrentUser();
@endphp
@if ($lines !== [])
    <x-filament::callout
        color="warning"
        icon="heroicon-o-exclamation-triangle"
        :heading="__('integration_warnings.title')"
    >
        <x-slot name="footer">
            <ul class="space-y-1 text-sm">
                @foreach ($lines as $line)
                    <li>
                        {{ $line['message'] }}
                        <x-filament::link :href="$line['url']">{{ __('integration_warnings.open') }}</x-filament::link>
                    </li>
                @endforeach
            </ul>
        </x-slot>
    </x-filament::callout>
@endif
