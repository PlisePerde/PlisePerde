<x-mail.layout :locale="$locale" :brand="$brand">
<x-slot:title>{{ __('mail.abandoned_cart.subject', [], $locale) }}</x-slot:title>
<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3">{{ __('mail.abandoned_cart.heading', [], $locale) }}</h1>
<p style="margin:0 0 8px;font-size:15px;line-height:1.6">{{ __('mail.abandoned_cart.body', [], $locale) }}</p>
@if ($codeLine)
<p style="margin:16px 0 0;font-size:15px;line-height:1.6"><strong>{{ __('mail.abandoned_cart.code_label', [], $locale) }}</strong><br>{{ $codeLine }}</p>
@endif
<x-mail.button :url="$link" :label="__('mail.abandoned_cart.action', [], $locale)" />
<x-slot:footer>{{ __('mail.abandoned_cart.footer', ['brand' => $brand], $locale) }} <a href="{{ $unsubscribeLink }}" style="color:#525252">{{ __('mail.abandoned_cart.unsubscribe', [], $locale) }}</a><x-mail.commercial-seller /></x-slot:footer>
</x-mail.layout>
