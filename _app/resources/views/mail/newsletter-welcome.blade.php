<x-mail.layout :locale="$locale" :brand="$brand">
<x-slot:title>{{ __('optional_mail.newsletter_welcome.subject', [], $locale) }}</x-slot:title>
<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3">{{ __('optional_mail.newsletter_welcome.heading', [], $locale) }}</h1>
<p style="margin:0;font-size:15px;line-height:1.6">{{ __('optional_mail.newsletter_welcome.body', [], $locale) }}</p>
<x-slot:footer>{{ __('optional_mail.newsletter_welcome.footer', ['brand' => $brand], $locale) }} <a href="{{ $unsubscribeLink }}" style="color:#525252">{{ __('optional_mail.newsletter_welcome.unsubscribe', [], $locale) }}</a><x-mail.commercial-seller /></x-slot:footer>
</x-mail.layout>
