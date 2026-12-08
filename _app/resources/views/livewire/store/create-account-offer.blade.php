<form wire:submit="create" class="flex max-w-md min-w-0 flex-col gap-stack border-t border-border pt-stack" data-error-title-prefix="{{ __('ds2_checkout.error_title_prefix') }}" novalidate>
    <x-store.error-summary />
    <h2 class="type-section-title break-words">{{ __('store.account_offer.title') }}</h2>
    <p class="type-body">{{ __('store.account_offer.intro') }}</p>
    <x-store.field name="password" :label="__('store.account_offer.password')" :error="$errors->first('password') ?: null">
        <x-store.input name="password" type="password" wire:model="password" autocomplete="new-password" :error="$errors->first('password') ?: null" />
    </x-store.field>
    <x-store.field name="passwordConfirmation" :label="__('store.account_offer.confirm')" :error="$errors->first('passwordConfirmation') ?: null">
        <x-store.input name="passwordConfirmation" type="password" wire:model="passwordConfirmation" autocomplete="new-password" :error="$errors->first('passwordConfirmation') ?: null" />
    </x-store.field>
    @if ($terms)
        <x-store.checkbox name="acceptTerms" id="acceptTerms" wire:model="acceptTerms" :label="$terms" :error="$errors->first('acceptTerms') ?: null" />
    @endif
    @if ($failure)
        <x-store.alert variant="danger">{{ $failure }}</x-store.alert>
    @endif
    <x-store.submit-button id="account-offer-submit" size="md" target="create" :slow-message="__('ds2_checkout.still_processing')">{{ __('store.account_offer.submit') }}</x-store.submit-button>
</form>
