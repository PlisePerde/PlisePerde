@props(['name' => 'update-prompt'])

<x-store.bottom-sheet :name="$name" :title="__('store.update_title')">
    <p class="type-body pb-stack">{{ __('store.update_body') }}</p>
    <div class="flex flex-wrap gap-action">
        <x-store.button variant="primary" x-data x-on:click="$dispatch('update-accepted'); $dispatch('close-{{ $name }}')">{{ __('store.update_action') }}</x-store.button>
        <x-store.button variant="secondary" x-data x-on:click="$dispatch('close-{{ $name }}')">{{ __('store.not_now') }}</x-store.button>
    </div>
</x-store.bottom-sheet>
