<x-mail.layout :locale="$locale" :brand="$brand">
<x-slot:title>{{ __('mail.dealer.'.$status.'.subject', [], $locale) }}</x-slot:title>
<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3">{{ __('mail.dealer.'.$status.'.heading', ['name' => $name], $locale) }}</h1>
<p style="margin:0 0 8px;font-size:15px;line-height:1.6">{{ __('mail.dealer.'.$status.'.body', [], $locale) }}</p>
@if ($note)
<p style="margin:0 0 8px;font-size:15px;line-height:1.6">{{ $note }}</p>
@endif
@if ($dealerCode)
<p style="margin:0 0 8px;font-size:15px;line-height:1.6">{{ __('mail.dealer.code_line', ['code' => $dealerCode], $locale) }}</p>
@endif
<x-slot:footer>{{ __('mail.dealer.footer', ['brand' => $brand], $locale) }}</x-slot:footer>
</x-mail.layout>
