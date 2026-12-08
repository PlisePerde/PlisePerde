<x-mail.layout :locale="$locale" :brand="$brand">
<x-slot:title>{{ __('mail.order.'.$status.'.subject', ['number' => $number], $locale) }}</x-slot:title>
<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3">{{ __('mail.order.'.$status.'.heading', [], $locale) }}</h1>
<p style="margin:0 0 8px;font-size:15px;line-height:1.6">{{ __('mail.order.'.$status.'.body', ['number' => $number], $locale) }}</p>
@if (($promised ?? null) !== null)
<p style="margin:0 0 8px;font-size:15px;line-height:1.6">{{ $promised }}</p>
@endif
@if (($refundNotice ?? null) !== null)
<p style="margin:0 0 8px;font-size:15px;line-height:1.6">{{ $refundNotice }}</p>
@endif
@if (($tracking ?? null) !== null)
<p style="margin:0 0 8px;font-size:15px;line-height:1.6">{{ $tracking }}</p>
@endif
@if (($summary ?? null) !== null)
<x-mail.order-summary :summary="$summary" :locale="$locale" />
@endif
@if ($withdrawalExempt)
<p style="margin:16px 0 0;font-size:14px;line-height:1.6">{{ __('mail.order.withdrawal_exempt', [], $locale) }}</p>
@endif
@if ($withdrawalLines !== [])
<ul style="margin:12px 0 0;padding-left:20px;font-size:14px;line-height:1.6">
@foreach ($withdrawalLines as $line)
<li>{{ $line['text'] }}</li>
@endforeach
</ul>
@endif
<x-mail.button :url="$link" :label="__('mail.order.view', [], $locale)" />
<x-slot:footer>{{ __('mail.order.footer', ['brand' => $brand], $locale) }}</x-slot:footer>
</x-mail.layout>
