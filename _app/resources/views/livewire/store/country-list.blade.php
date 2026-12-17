<div class="locale-all-countries" data-country-list>
    @if ($choices !== [])
        <x-store.country-choices :choices="$choices" :columns="true" :return="null" class="pb-2" />
    @elseif (! $loaded)
        <p class="type-eyebrow locale-heading">{{ __('language_menu.country') }}</p>
    @endif
</div>
