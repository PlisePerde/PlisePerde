<p class="type-body" data-payment-countdown x-data="countdown(@js($deadline), @js(__('order_page.countdown.expired')), @js(__('order_page.countdown.label')))">
    {{ __('order_page.countdown.label') }}: <span class="tabular-nums tabular-nums" x-text="remaining" aria-live="off"></span>
    <span class="sr-only" role="status" aria-live="polite" x-text="announcement"></span>
</p>
