{{-- The products this browser opened lately (K-09); the list stays hidden while it is empty. --}}
@if (app(\App\Settings\AppearanceSettings::class)->recently_viewed_everywhere)
    <div {{ $attributes->class('container-page [&:has(section:not([hidden]))]:pb-section') }} data-recently-viewed>
        <livewire:store.saved-products kind="recent" />
    </div>
@endif
