<x-mail.layout :locale="$locale" :brand="$brand">
<x-slot:title>{{ __('measurement.mail.subject', ['number' => $number], $locale) }}</x-slot:title>
<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3">{{ __('measurement.mail.heading', [], $locale) }}</h1>
<p style="margin:0 0 16px;font-size:15px;line-height:1.6">{{ __('measurement.mail.body', ['number' => $number], $locale) }}</p>
<table role="presentation" style="margin:0 0 16px;font-size:15px;line-height:1.6;border-collapse:collapse">
@foreach ($lines as $line)
<tr><td style="padding:2px 16px 2px 0">{{ $line['name'] }}</td><td><strong>{{ $line['from'] }} → {{ $line['to'] }}</strong></td></tr>
@endforeach
</table>
<p style="margin:0 0 16px;font-size:15px;line-height:1.6">{{ __('measurement.mail.'.$state, ['amount' => $difference], $locale) }}</p>
<x-mail.button :url="$link" :label="__('mail.order.view', [], $locale)" />
<x-slot:footer>{{ __('mail.order.footer', ['brand' => $brand], $locale) }}</x-slot:footer>
</x-mail.layout>
