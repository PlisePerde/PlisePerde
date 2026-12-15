{{-- The divider runs the width of the column like every block above it; the fields keep a readable width and the button its own. --}}
<form wire:submit="create" class="flex min-w-0 flex-col gap-stack border-t border-border pt-stack" data-error-title-prefix="{{ __('ds2_checkout.error_title_prefix') }}" novalidate>
    <h2 class="type-section-title break-words">{{ __('store.account_offer.title') }}</h2>
    <p class="type-body max-w-prose">{{ __('store.account_offer.intro') }}</p>
    <div class="flex max-w-md min-w-0 flex-col gap-stack">
        <x-store.password-field name="password" :label="__('store.account_offer.password')" :error="$errors->first('password') ?: null" :min-length="config()->integer('security.password.min_length')" wire:model="password" />
        @if ($terms)
            <x-store.checkbox name="acceptTerms" id="acceptTerms" wire:model="acceptTerms" :label="$terms" :error="$errors->first('acceptTerms') ?: null" />
        @endif
        @if ($failure)
            <x-store.alert variant="danger">{{ $failure }}</x-store.alert>
        @endif
    </div>
    <x-store.submit-button id="account-offer-submit" size="md" target="create" class="sm:items-start" :slow-message="__('ds2_checkout.still_processing')">{{ __('store.account_offer.submit') }}</x-store.submit-button>
</form>
