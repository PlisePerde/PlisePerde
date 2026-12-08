<x-mail.layout :locale="$locale" :brand="$brand">
<x-slot:title>{{ __('privacy_request.mail.subject', [], $locale) }}</x-slot:title>
<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3">{{ __('privacy_request.mail.heading', [], $locale) }}</h1>
<p style="margin:0 0 16px;font-size:15px;line-height:1.6">{{ trans_choice('privacy_request.mail.body', (int) $hours, ['hours' => $hours], $locale) }}</p>
<x-mail.button :url="$url" :label="__('privacy_request.mail.button', [], $locale)" />
<x-slot:footer>{{ __('privacy_request.mail.footer', ['brand' => $brand], $locale) }}</x-slot:footer>
</x-mail.layout>
