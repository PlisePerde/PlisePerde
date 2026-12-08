@php($privacyNotice = app(\App\Services\Legal\LegalPages::class)->link('kvkk_notice', app()->getLocale()))
@if ($privacyNotice)
    <p {{ $attributes->class('flex min-w-0 flex-wrap items-center gap-x-title-desc') }} data-privacy-notice-link><span class="type-body min-w-0">{{ __('checkout_legal.privacy_notice') }}</span> <a href="{{ $privacyNotice['url'] }}" class="tap type-body inline-flex min-w-0 items-center break-words underline" target="_blank" rel="noopener">{{ $privacyNotice['label'] }}</a></p>
@endif
