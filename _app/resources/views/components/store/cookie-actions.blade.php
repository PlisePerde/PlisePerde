@props(['form'])

{{-- The three answers of the preference form; in the dialog they stand under the scrolling part and still submit it. --}}
<div class="flex flex-wrap gap-2" data-consent-actions>
    <x-store.button type="button" variant="secondary" class="grow" x-on:click="$wire.rejectAll(window.cookieConsent.id())">{{ __('store.cookies.reject_all') }}</x-store.button>
    <x-store.button type="submit" variant="secondary" class="grow" :form="$form">{{ __('store.cookies.save') }}</x-store.button>
    <x-store.button type="button" variant="secondary" class="grow" x-on:click="$wire.acceptAll(window.cookieConsent.id())">{{ __('store.cookies.accept_all') }}</x-store.button>
</div>
