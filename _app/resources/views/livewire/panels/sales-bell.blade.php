<div class="flex items-center">
    @if ($allowed)
        {{-- keep-alive: the poll goes on while the tab is in the background, which is where a dashboard left open for hours usually is. The menu wears Filament's dropdown classes but is opened and closed only by resources/js/filament/sales-bell.js (on click, never on mousedown); wire:ignore keeps Livewire updates away from it and wire:target.except keeps the poll from dimming its items (docs/06-panels/blueprints/admin-sales-bell.md, BELL-03). --}}
        <div wire:poll.{{ $seconds }}s.keep-alive="check" class="flex items-center" data-sales-bell
            data-label-on="{{ __('payments_admin.alert.on') }}" data-label-off="{{ __('payments_admin.alert.off') }}" data-label-blocked="{{ __('payments_admin.alert.blocked') }}"
            data-notice-on="{{ __('payments_admin.alert.turned_on') }}" data-notice-off="{{ __('payments_admin.alert.turned_off') }}" data-notice-failed="{{ __('payments_admin.alert.failed') }}">
            <div data-sales-bell-menu wire:ignore>
                <button type="button" class="fi-icon-btn fi-size-md" data-sales-bell-trigger data-state="on" aria-haspopup="menu" aria-expanded="false" aria-controls="sales-bell-menu" aria-label="{{ __('payments_admin.alert.on') }}" title="{{ __('payments_admin.alert.on') }}">
                    <span data-icon-on><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedSpeakerWave" class="fi-icon-btn-icon size-6" /></span>
                    <span data-icon-off hidden><x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedSpeakerXMark" class="fi-icon-btn-icon size-6" /></span>
                </button>

                <div id="sales-bell-menu" class="fi-dropdown-panel" role="menu" data-sales-bell-panel hidden>
                    <x-filament::dropdown.header :icon="\Filament\Support\Icons\Heroicon::OutlinedSpeakerWave" color="success" data-sales-bell-status="on">{{ __('payments_admin.alert.on') }}</x-filament::dropdown.header>
                    <x-filament::dropdown.header :icon="\Filament\Support\Icons\Heroicon::OutlinedSpeakerXMark" color="gray" data-sales-bell-status="off" hidden>{{ __('payments_admin.alert.off') }}</x-filament::dropdown.header>
                    <x-filament::dropdown.header :icon="\Filament\Support\Icons\Heroicon::OutlinedExclamationTriangle" color="warning" data-sales-bell-status="blocked" hidden>{{ __('payments_admin.alert.blocked') }}</x-filament::dropdown.header>

                    <x-filament::dropdown.list>
                        <x-filament::dropdown.list.item :loading-indicator="false" wire:target.except="check" :icon="\Filament\Support\Icons\Heroicon::OutlinedPlay" color="primary" data-sales-bell-test>{{ __('payments_admin.alert.test') }}</x-filament::dropdown.list.item>
                        <x-filament::dropdown.list.item :loading-indicator="false" wire:target.except="check" :icon="\Filament\Support\Icons\Heroicon::OutlinedSpeakerXMark" data-sales-bell-mute>{{ __('payments_admin.alert.mute') }}</x-filament::dropdown.list.item>
                        <x-filament::dropdown.list.item :loading-indicator="false" wire:target.except="check" :icon="\Filament\Support\Icons\Heroicon::OutlinedSpeakerWave" color="primary" data-sales-bell-unmute hidden>{{ __('payments_admin.alert.unmute') }}</x-filament::dropdown.list.item>
                    </x-filament::dropdown.list>
                </div>
            </div>
        </div>
    @endif
</div>
