{{-- Typing a district fills the province and district selects below (MUS-75). wire:ignore keeps the open list through re-renders; the suggestions arrive as events. --}}
<div wire:ignore wire:key="place-search-{{ $box }}" class="sm:max-w-md" data-place-search="{{ $box }}">
    <x-store.address-autocomplete
        :name="$box"
        :label="__('controls.place_search')"
        :hint="__('controls.place_search_hint')"
        :remote="true"
        :fields="false"
        x-on:store-combobox-query.debounce.300ms="$wire.searchPlaces($event.detail.id, $event.detail.query)"
        x-on:store-address-chosen="$wire.choosePlace($event.detail.id, $event.detail.value)"
        x-on:keydown.enter.prevent=""
    />
</div>
