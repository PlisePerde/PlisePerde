{{-- The lasting way to install the app from the account page; shown by resources/js/pwa.js only where it leads somewhere. --}}
<div data-install-entry hidden>
    <x-store.button variant="secondary" class="w-full sm:w-auto" data-install-open><x-store.icon name="arrow-down-tray" />{{ __('store.install_entry') }}</x-store.button>
</div>
