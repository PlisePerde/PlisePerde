{{-- The mark of a link that leaves the website, for a card link that draws it beside its title (x-store.link with :mark="false"). --}}
@if (app(\App\Services\Store\LinkNavigation::class)->isOutsideWebLink(\App\Services\Routing\SiteUrl::relative($url)))
    <x-store.icon name="arrow-top-right-on-square" size="sm" class="ms-1 inline-block align-text-bottom" data-external-mark /><span class="sr-only"> ({{ __('external_link.opens_outside') }})</span>
@endif
