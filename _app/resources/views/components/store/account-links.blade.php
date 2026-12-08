@php($paths = app(\App\Services\Routing\CustomerPanelPaths::class))

{{-- The three ways in for a visitor who is not signed in. It holds nothing about anybody, so it may sit in a cached page. --}}
<div class="flex min-w-0 flex-col gap-action p-card-compact" data-account-links>
    <p class="type-card-title text-center break-words">{{ __('store_header.account.welcome') }}</p>
    <div class="grid grid-cols-2 gap-2">
        <x-store.button variant="primary" :href="$paths->signIn()" class="w-full">{{ __('store_header.account.sign_in') }}</x-store.button>
        <x-store.button variant="secondary" :href="$paths->register()" class="w-full">{{ __('store_header.account.register') }}</x-store.button>
    </div>
    <x-store.link :href="$paths->passwordRequest()" class="tap type-body inline-flex min-h-11 items-center justify-center text-center underline">{{ __('store_header.account.forgot_password') }}</x-store.link>
</div>
