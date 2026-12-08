<!doctype html>
<html lang="{{ $locale }}">
<head>
<meta charset="utf-8">
<title>{{ __('documents.picking_list', [], $locale) }}</title>
@include('pdf.partials.styles')
</head>
<body>
@include('pdf.partials.brand')
<h1>{{ __('documents.picking_list', [], $locale) }}</h1>
<p class="mono">{{ __('documents.number', [], $locale) }}: {{ $number }}</p>
<img src="{{ $barcode }}" alt="{{ $number }}" width="260" height="50">
<img src="{{ $qr }}" alt="{{ $number }}" width="70" height="70" align="right">
<table>
    <thead><tr><th>{{ __('documents.product', [], $locale) }}</th><th>{{ __('documents.size', [], $locale) }}</th><th>{{ __('documents.quantity', [], $locale) }}</th></tr></thead>
    <tbody>
    @foreach ($items as $item)
        <tr><td>{{ $item['line_no'] }}. {{ $item['name'] }}@foreach ($item['options'] as $option)<br><span class="small">{{ $option }}</span>@endforeach @if ($item['sku'])<br><span class="mono muted">{{ $item['sku'] }}</span>@endif</td><td class="mono">{{ $item['size'] ?? '—' }}</td><td>{{ $item['quantity'] }}</td></tr>
        @foreach ($item['materials'] as $material)
            <tr><td class="muted">↳ {{ $material['name'] }} <span class="mono">({{ $material['code'] }})</span></td><td></td><td class="mono">{{ $material['quantity'] }} {{ __('documents.units.'.$material['unit'], [], $locale) }}</td></tr>
        @endforeach
    @endforeach
    </tbody>
</table>
</body>
</html>
