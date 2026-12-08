<div class="flex max-w-2xl min-w-0 flex-col gap-group">
    @if ($sent)
        <x-store.alert variant="success" data-form-done>{{ __('store.dealer.sent') }}</x-store.alert>
    @else
        <form wire:submit="submit" class="flex min-w-0 flex-col gap-field-gap" novalidate>
            <x-store.error-summary />
            <x-store.honeypot model="website" />
            <x-store.turnstile />
            <x-store.field name="company" :label="__('store.form.company')" :error="$errors->first('company') ?: null">
                <x-store.input name="company" wire:model="company" autocomplete="organization" :error="$errors->first('company') ?: null" />
            </x-store.field>
            <x-store.field name="contact" :label="__('store.form.contact')" :error="$errors->first('contact') ?: null">
                <x-store.input name="contact" wire:model="contact" autocomplete="name" :error="$errors->first('contact') ?: null" />
            </x-store.field>
            <x-store.field name="email" :label="__('store.checkout.email')" :error="$errors->first('email') ?: null">
                <x-store.input name="email" type="email" wire:model="email" autocomplete="email" :error="$errors->first('email') ?: null" />
            </x-store.field>
            <x-store.field name="phone" :label="__('store.checkout.phone')" :error="$errors->first('phone') ?: null">
                <x-store.phone-input :countries="$this->phoneCountryOptions()" :country="$phoneCountry" :error="$errors->first('phone') ?: null" />
            </x-store.field>
            <x-store.field name="taxNumber" :optional="true" :label="__('store.dealer.tax_number')" :error="$errors->first('taxNumber') ?: null">
                <x-store.input name="taxNumber" wire:model="taxNumber" :error="$errors->first('taxNumber') ?: null" />
            </x-store.field>
            <x-store.field name="city" :optional="true" :label="__('store.dealer.city')" :error="$errors->first('city') ?: null">
                <x-store.input name="city" wire:model="city" autocomplete="address-level1" :error="$errors->first('city') ?: null" />
            </x-store.field>
            <x-store.field name="message" :optional="true" :label="__('store.dealer.message')" :error="$errors->first('message') ?: null">
                <x-store.textarea name="message" wire:model="message" rows="5" :error="$errors->first('message') ?: null" />
            </x-store.field>
            @if ($failure)
                <x-store.alert variant="danger">{{ $failure }}</x-store.alert>
            @endif
            <x-store.button type="submit" variant="primary">{{ __('store.dealer.submit') }}</x-store.button>
            <x-store.privacy-notice />
        </form>
    @endif
</div>
