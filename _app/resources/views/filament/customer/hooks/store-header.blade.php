@php
    $general = app(\App\Settings\GeneralSettings::class);
    $contact = app(\App\Settings\ContactSettings::class);
    $menu = app(\App\Services\Store\StoreNavigation::class)->header();
    $announcement = app(\App\Services\Store\AnnouncementBar::class)->current(app()->getLocale());
@endphp
{{-- The shop's own header, exactly as the shop pages print it (spec 065 B item 8): same bar, same search field, same previews. --}}
@if ($announcement !== null)
    <x-store.announcement-bar :left="$announcement['text']" :href="$announcement['url']" :phone="$contact->phone_display" :phone-e164="$contact->phone_e164" :dismissible="app(\App\Settings\AppearanceSettings::class)->announcement_dismissible" />
@endif
<x-store.header :menu="$menu" :sticky="false" />
<x-store.app-bar :title="$general->brand_name" :cart-count="app(\App\Services\Cart\CurrentCart::class)->count()" :shareable="false" />
<x-store.shell-menu :menu="$menu" />
