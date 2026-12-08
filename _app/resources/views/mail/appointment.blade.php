<x-mail.layout :locale="$locale" :brand="$brand">
<x-slot:title>{{ __('mail.appointment.subject.'.$event, [], $locale) }}</x-slot:title>
<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3">{{ __('mail.appointment.subject.'.$event, [], $locale) }}</h1>
<p style="margin:0 0 16px;font-size:15px;line-height:1.6">{{ __('mail.appointment.hello', ['name' => $name], $locale) }}</p>
<p style="margin:0 0 16px;font-size:15px;line-height:1.6">{{ __('mail.appointment.body.'.$event, ['kind' => __('mail.appointment.kind.'.$kind, [], $locale)], $locale) }}</p>
@if ($when)
<p style="margin:0 0 16px;font-size:18px;font-weight:700">{{ $when }}</p>
@endif
<x-slot:footer>{{ __('mail.customer_service', ['brand' => $brand], $locale) }}</x-slot:footer>
</x-mail.layout>
