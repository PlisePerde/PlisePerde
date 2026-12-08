@props(['name' => 'install-prompt'])

{{-- One sheet for every way of installing; the script shows the part that fits the browser (ADR-0764). --}}
<x-store.bottom-sheet :name="$name" :title="__('store.install_title')">
    <p class="type-body pb-stack" data-install-view="prompt">{{ __('store.install_body') }}</p>
    <p class="type-body pb-stack" data-install-view="ios" hidden>{{ __('store.install_ios') }}</p>
    <p class="type-body pb-stack" data-install-view="mac" hidden>{{ __('store.install_mac') }}</p>
    <div class="flex flex-wrap gap-action">
        <span data-install-view="prompt"><x-store.button variant="primary" x-data x-on:click="$dispatch('install-accepted'); $dispatch('close-{{ $name }}')">{{ __('store.install_action') }}</x-store.button></span>
        <x-store.button variant="secondary" x-data x-on:click="$dispatch('install-dismissed'); $dispatch('close-{{ $name }}')">{{ __('store.not_now') }}</x-store.button>
    </div>
</x-store.bottom-sheet>
