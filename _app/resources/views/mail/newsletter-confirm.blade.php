<x-mail.layout :locale="$locale" :brand="$brand">
<x-slot:title>{{ __('newsletter.mail.subject', [], $locale) }}</x-slot:title>
<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3">{{ __('newsletter.mail.heading', [], $locale) }}</h1>
<p style="margin:0 0 16px;font-size:15px;line-height:1.6">{{ trans_choice('newsletter.mail.body', (int) $hours, ['hours' => $hours], $locale) }}</p>
<x-mail.button :url="$url" :label="__('newsletter.mail.button', [], $locale)" />
<x-slot:footer>{{ __('newsletter.mail.footer', ['brand' => $brand], $locale) }}</x-slot:footer>
</x-mail.layout>
