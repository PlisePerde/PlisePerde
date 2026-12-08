<div class="flex max-w-xl min-w-0 flex-col gap-stack">
    @if ($failure)
        <x-store.alert variant="danger">{{ $failure }}</x-store.alert>
    @endif
    @if ($recipient === '')
        <form wire:submit="requestCode" class="flex min-w-0 flex-col gap-field-gap" novalidate>
            <x-store.error-summary />
            <x-store.honeypot model="website" />
            <x-store.field name="orderNumber" :label="__('store.order_thanks.number')" :error="$errors->first('orderNumber') ?: null" required>
                <x-store.input name="orderNumber" wire:model="orderNumber" autocomplete="off" :error="$errors->first('orderNumber') ?: null" />
            </x-store.field>
            <x-store.field name="phone" :label="__('store.review_access.phone')" :hint="__('store.review_access.phone_hint')" :error="$errors->first('phone') ?: null" required>
                <x-store.phone-input :countries="$this->phoneCountryOptions()" :country="$phoneCountry" :error="$errors->first('phone') ?: null" />
            </x-store.field>
            <div><x-store.button type="submit" variant="primary">{{ __('store.review_access.send_code') }}</x-store.button></div>
        </form>
    @else
        <form wire:submit="verifyCode" class="flex min-w-0 flex-col gap-field-gap" novalidate>
            <x-store.error-summary />
            <p role="status" class="type-description">{{ __('store.review_access.code_sent') }}</p>
            <x-store.field name="code" :label="__('store.review_access.code')" :error="$errors->first('code') ?: null" required>
                <x-store.input name="code" wire:model="code" inputmode="numeric" autocomplete="one-time-code" :error="$errors->first('code') ?: null" />
            </x-store.field>
            <div class="flex flex-wrap gap-action">
                <x-store.button type="submit" variant="primary">{{ __('store.review_access.verify') }}</x-store.button>
                <x-store.button type="button" variant="secondary" wire:click="startOver">{{ __('store.review_access.start_over') }}</x-store.button>
            </div>
        </form>
    @endif
</div>
