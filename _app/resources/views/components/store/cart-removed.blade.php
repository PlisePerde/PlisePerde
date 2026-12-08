@props(['name', 'action' => 'undoRemoval'])

{{-- What was just taken out of the cart, with the way back (S-05). action is the Livewire method that brings it back. --}}
<x-store.alert {{ $attributes }} data-cart-removed>
    <div class="flex flex-wrap items-center justify-between gap-action">
        <p class="min-w-0 break-words">{{ __('store.cart.removed', ['name' => $name]) }}</p>
        <x-store.button variant="secondary" size="sm" :wire:click="$action">{{ __('store.cart.undo') }}</x-store.button>
    </div>
</x-store.alert>
