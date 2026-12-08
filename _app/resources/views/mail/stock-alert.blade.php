<x-mail.layout :locale="$locale" :brand="$brand">
<x-slot:title>{{ __('mail.stock.'.$key.'.subject', [], $locale) }}</x-slot:title>
<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3">{{ __('mail.stock.'.$key.'.heading', [], $locale) }}</h1>
<p style="margin:0 0 8px;font-size:15px;line-height:1.6">{{ __('mail.stock.'.$key.'.body', [], $locale) }}</p>
<x-mail.button :url="$link" :label="__('mail.stock.'.$key.'.action', [], $locale)" />
<x-slot:footer>{{ __('mail.stock.footer', ['brand' => $brand], $locale) }}@if ($cancelLink) <a href="{{ $cancelLink }}">{{ __('mail.stock.cancel', [], $locale) }}</a>@endif</x-slot:footer>
</x-mail.layout>
