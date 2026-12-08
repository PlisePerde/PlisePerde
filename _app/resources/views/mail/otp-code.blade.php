<x-mail.layout :locale="$locale" :brand="$brand">
<x-slot:title>{{ __('mail.otp.heading', [], $locale) }}</x-slot:title>
<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3">{{ __('mail.otp.heading', [], $locale) }}</h1>
<p style="margin:0 0 16px;font-size:15px;line-height:1.6">{{ trans_choice('mail.otp.body', $minutes, ['minutes' => $minutes], $locale) }}</p>
<p style="margin:0 0 16px;font-size:32px;letter-spacing:6px;font-weight:700;font-family:monospace">{{ $code }}</p>
@if ($link)
<x-mail.button :url="$link" :label="__('mail.otp.link', [], $locale)" />
@endif
<p style="margin:0;font-size:13px;color:#525252">{{ __('mail.otp.ignore', [], $locale) }}</p>
<x-slot:footer>{{ __('mail.otp.footer', ['brand' => $brand], $locale) }}</x-slot:footer>
</x-mail.layout>
