@php
    $contact = app(\App\Settings\ContactSettings::class);
    $contactUrl = app(\App\Services\Routing\StorePages::class)->url('contact');
@endphp

{{-- The two ways to ask about a content page (page-header.md §3, type content). --}}
@if ($contact->whatsapp_e164 !== '')
    <x-store.button variant="secondary" :href="app(\App\Services\Messaging\WhatsAppChatLink::class)->to($contact->whatsapp_e164)">{{ __('product_page.shell.whatsapp') }}</x-store.button>
@endif
<x-store.button variant="secondary" :href="$contactUrl">{{ __('storefront_states.contact') }}</x-store.button>
