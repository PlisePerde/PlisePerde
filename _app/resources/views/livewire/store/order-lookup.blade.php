<form wire:submit="search" class="flex max-w-xl min-w-0 flex-col gap-stack" data-error-title-prefix="{{ __('ds2_checkout.error_title_prefix') }}" novalidate>
    <x-store.error-summary />
    <x-store.honeypot model="website" />
    @if ($failure)
        <x-store.alert variant="danger" tabindex="-1" data-form-error>{{ $failure }}</x-store.alert>
    @endif
    <x-store.field name="orderNumber" :label="__('store.order_thanks.number')" :error="$errors->first('orderNumber') ?: null" required>
        <x-store.input name="orderNumber" wire:model="orderNumber" autocomplete="off" autocapitalize="characters" spellcheck="false" enterkeyhint="next" :error="$errors->first('orderNumber') ?: null" />
    </x-store.field>
    <x-store.field name="contact" :label="__('store.lookup.contact')" :error="$errors->first('contact') ?: null" required>
        <x-store.input name="contact" wire:model="contact" autocomplete="off" autocapitalize="none" spellcheck="false" enterkeyhint="search" :error="$errors->first('contact') ?: null" />
    </x-store.field>
    <x-store.submit-button id="order-lookup-submit" target="search" :slow-message="__('ds2_checkout.still_processing')">{{ __('store.lookup.submit') }}</x-store.submit-button>
</form>
