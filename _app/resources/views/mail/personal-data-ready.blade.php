<x-mail.layout :locale="$locale" :brand="$brand">
<x-slot:title>{{ __('mail.privacy.subject', [], $locale) }}</x-slot:title>
<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3">{{ __('mail.privacy.heading', [], $locale) }}</h1>
<p style="margin:0 0 16px;font-size:15px;line-height:1.6">{{ trans_choice('mail.privacy.body', (int) $hours, ['hours' => $hours], $locale) }}</p>
<x-mail.button :url="$url" :label="__('mail.privacy.button', [], $locale)" />
<x-slot:footer>{{ __('mail.privacy.footer', ['brand' => $brand], $locale) }}</x-slot:footer>
</x-mail.layout>
