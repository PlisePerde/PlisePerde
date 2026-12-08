<!doctype html>
<html lang="{{ $locale }}">
<head>
<meta charset="utf-8">
<title>{{ __('documents_extra.delivery_note.title', [], $locale) }}</title>
@include('pdf.partials.styles')
</head>
<body>
@include('pdf.partials.brand')
<h1>{{ __('documents_extra.delivery_note.title', [], $locale) }}</h1>
<table class="plain">
    <tr><td>{{ __('documents.number', [], $locale) }}</td><td class="mono">{{ $number }}</td></tr>
    <tr><td>{{ __('documents_extra.delivery_note.shipment', [], $locale) }}</td><td class="mono">{{ $shipment }}</td></tr>
    <tr><td>{{ __('documents.carrier', [], $locale) }}</td><td>{{ $carrier ?? '—' }}</td></tr>
    <tr><td>{{ __('documents_extra.delivery_note.tracking', [], $locale) }}</td><td class="mono">{{ $tracking ?? __('documents_extra.delivery_note.tracking_pending', [], $locale) }}</td></tr>
    <tr><td>{{ __('documents_extra.delivery_note.date', [], $locale) }}</td><td>{{ $date ?? '—' }}</td></tr>
    <tr><td>{{ __('documents_blocks.shipping.parcels', [], $locale) }}</td><td>{{ $parcels }}</td></tr>
</table>
<p><strong>{{ __('documents_extra.delivery_note.address', [], $locale) }}</strong><br>
@if ($recipient === null)
<span class="muted">{{ __('documents_extra.delivery_note.address_hidden', [], $locale) }}</span>
@else
{{ $recipient['name'] }}<br>
@foreach ($recipient['lines'] as $line){{ $line }}<br>@endforeach
@if ($recipient['phone'])<span class="mono">{{ $recipient['phone'] }}</span>@endif
@endif
</p>
<table>
    <thead><tr><th>{{ __('documents.product', [], $locale) }}</th><th>{{ __('documents_extra.sku', [], $locale) }}</th><th>{{ __('documents.size', [], $locale) }}</th><th>{{ __('documents.quantity', [], $locale) }}</th></tr></thead>
    <tbody>
    @foreach ($items as $item)
        <tr><td>{{ $item['name'] }}@foreach ($item['options'] as $option)<br><span class="muted small">{{ $option }}</span>@endforeach</td><td class="mono">{{ $item['sku'] }}</td><td class="mono">{{ $item['size'] ?? '—' }}</td><td>{{ $item['quantity'] }}</td></tr>
    @endforeach
    </tbody>
</table>
<table>
    <tr>
        <td style="height:28mm;width:50%"><strong>{{ __('documents_extra.delivery_note.delivered_by', [], $locale) }}</strong><br><span class="muted">{{ __('documents_extra.delivery_note.name_signature', [], $locale) }}</span></td>
        <td style="height:28mm;width:50%"><strong>{{ __('documents_extra.delivery_note.received_by', [], $locale) }}</strong><br><span class="muted">{{ __('documents_extra.delivery_note.name_signature', [], $locale) }}</span></td>
    </tr>
</table>
<p class="muted">{{ __('documents_extra.delivery_note.legal_note', [], $locale) }}</p>
@include('pdf.partials.business')
</body>
</html>
