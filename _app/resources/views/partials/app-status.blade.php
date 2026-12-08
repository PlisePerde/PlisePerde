{{-- What a native app tells on its own: the pull-to-refresh arrow of the iPhone home-screen app and the lost or restored connection (ADR-0764). --}}
<div data-pull-indicator class="app-pull" hidden>
    <span data-pull-icon class="app-pull-icon" aria-hidden="true"><x-store.icon name="arrow-path" /></span>
    <span class="sr-only" role="status" data-pull-status data-text="{{ __('store.pwa.refreshing') }}"></span>
</div>
<div data-connection class="app-connection" role="status" aria-live="polite" data-offline="{{ __('store.pwa.offline_now') }}" data-online="{{ __('store.pwa.online_again') }}"></div>
