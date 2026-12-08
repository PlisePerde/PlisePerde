<x-mail.layout :locale="$locale" :brand="$brand">
<x-slot:title>{{ __('returns.mail.'.$step.'.subject', ['number' => $number], $locale) }}</x-slot:title>
<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3">{{ __('returns.mail.'.$step.'.heading', [], $locale) }}</h1>
<p style="margin:0 0 8px;font-size:15px;line-height:1.6">{{ __('returns.mail.'.$step.'.body', ['number' => $number], $locale) }}</p>
@if ($notice)
<p style="margin:0 0 8px;font-size:15px;line-height:1.6">{{ $notice }}</p>
@endif
@foreach ($pieces as $piece)
<p style="margin:0 0 4px;font-size:15px;line-height:1.6">{{ $piece }}</p>
@endforeach
@if ($note)
<p style="margin:0 0 8px;font-size:15px;line-height:1.6"><strong>{{ __('returns.mail.note', [], $locale) }}</strong> {{ $note }}</p>
@endif
@if ($code)
<p style="margin:0 0 8px;font-size:15px;line-height:1.6"><strong>{{ __('returns.mail.code', [], $locale) }}</strong> {{ $code }}</p>
@endif
@if (($carrier ?? null))
<p style="margin:0 0 8px;font-size:15px;line-height:1.6"><strong>{{ __('returns.mail.carrier', [], $locale) }}</strong> {{ $carrier }}</p>
@endif
@if (($address ?? null))
<p style="margin:0 0 8px;font-size:15px;line-height:1.6"><strong>{{ __('returns.mail.address', [], $locale) }}</strong> {{ $address }}</p>
@endif
<p style="margin:24px 0 0"><a href="{{ $link }}" style="display:inline-block;padding:12px 24px;background:{{ app(\App\Services\Appearance\BrandColour::class)->primary() }};color:#ffffff;text-decoration:none;font-size:15px">{{ __('mail.order.view', [], $locale) }}</a></p>
<x-slot:footer>{{ __('mail.order.footer', ['brand' => $brand], $locale) }}</x-slot:footer>
</x-mail.layout>
