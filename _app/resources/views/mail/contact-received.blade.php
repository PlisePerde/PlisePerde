<x-mail.layout :locale="$locale" :brand="$brand">
<x-slot:title>{{ __('received_mail.contact.subject', [], $locale) }}</x-slot:title>
<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3">{{ __('received_mail.contact.heading', [], $locale) }}</h1>
<p style="margin:0 0 8px;font-size:15px;line-height:1.6">{{ __('mail.appointment.hello', ['name' => $name], $locale) }}</p>
<p style="margin:0;font-size:15px;line-height:1.6">{{ __('received_mail.contact.body', [], $locale) }}</p>
<x-slot:footer>{{ __('mail.customer_service', ['brand' => $brand], $locale) }}</x-slot:footer>
</x-mail.layout>
