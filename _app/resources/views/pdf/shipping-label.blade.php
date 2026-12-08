<!doctype html>
<html lang="{{ $locale }}">
<head>
<meta charset="utf-8">
<title>{{ __('documents.shipping_label', [], $locale) }}</title>
@include('pdf.partials.styles', ['margin' => '6mm'])
</head>
<body>
<p class="brand">{{ $identity['name'] }} · <span class="mono">{{ $number }}</span></p>
<h1>{{ __('documents.shipping_label', [], $locale) }}</h1>
@if ($anonymous)
<p><strong>{{ __('documents.recipient', [], $locale) }}</strong><br><span class="muted">{{ __('shipping_label.recipient_hidden', [], $locale) }}</span></p>
@else
<p><strong>{{ __('documents.recipient', [], $locale) }}</strong><br>{{ $recipient }}<br>
@foreach ($address as $line){{ $line }}<br>@endforeach
@if ($phone)<span class="mono">{{ $phone }}</span>@endif</p>
@endif
<p class="muted">{{ __('documents.carrier', [], $locale) }}: {{ $carrier }}@if ($weight) · {{ $weight }}@endif</p>
<p class="muted small"><strong>{{ __('shipping_label.sender', [], $locale) }}</strong><br>{{ $identity['name'] }}<br>
@foreach ($sender as $line){{ $line }}<br>@endforeach</p>
<img src="{{ $barcode }}" alt="{{ $tracking ?? $shipment }}" width="260" height="50">
@if ($tracking)
<p class="mono">{{ $tracking }}</p>
@else
<p>{{ __('documents_extra.delivery_note.tracking', [], $locale) }}: {{ __('documents_extra.delivery_note.tracking_pending', [], $locale) }}</p>
<p class="mono small">{{ __('documents_blocks.shipping.shipment', [], $locale) }}: {{ $shipment }}</p>
@endif
</body>
</html>
