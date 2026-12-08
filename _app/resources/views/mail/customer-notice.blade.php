<x-mail.layout :locale="$locale" :brand="$brand">
<x-slot:title>{{ $heading }}</x-slot:title>
<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3">{{ $heading }}</h1>
<p style="margin:0;font-size:15px;line-height:1.6">{{ $body }}</p>
@if ($link)
<x-mail.button :url="$link" :label="__('customer_notices.open', [], $locale)" />
@endif
<x-slot:footer>{{ __('customer_notices.footer', ['brand' => $brand], $locale) }}</x-slot:footer>
</x-mail.layout>
