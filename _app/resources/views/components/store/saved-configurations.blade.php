{{-- The sizes and choices kept in this browser (W-11, S-09); the list and its buttons are in the Livewire component, which draws nothing while the list is empty. --}}
@if (app(\App\Settings\CartSettings::class)->saved_list_enabled)
    <livewire:store.saved-configurations :class="(string) $attributes->get('class')" />
@endif
