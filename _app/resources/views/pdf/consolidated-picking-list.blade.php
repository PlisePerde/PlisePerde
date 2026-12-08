<!doctype html>
<html lang="{{ $locale }}">
<head>
<meta charset="utf-8">
<title>{{ __('documents.consolidated_picking_list', [], $locale) }}</title>
@include('pdf.partials.styles')
</head>
<body>
@include('pdf.partials.brand')
<h1>{{ __('documents.consolidated_picking_list', [], $locale) }}</h1>
<p class="muted">{{ __('documents.printed_at', [], $locale) }}: {{ $printedAt }} · {{ __('documents.order_count', [], $locale) }}: {{ $orders }}</p>
@if ($rows === [])
<p class="muted">{{ __('documents_blocks.production.nothing_to_pick', [], $locale) }}</p>
@else
<table>
    <thead><tr><th>{{ __('documents.component', [], $locale) }}</th><th>{{ __('documents.quantity', [], $locale) }}</th><th>{{ __('documents.orders_column', [], $locale) }}</th></tr></thead>
    <tbody>
    @foreach ($rows as $row)
        <tr><td>{{ $row['name'] }} <span class="mono">({{ $row['code'] }})</span></td><td class="mono">{{ $row['quantity'] }} {{ __('documents.units.'.$row['unit'], [], $locale) }}</td><td class="mono small">{{ implode(', ', $row['orders']) }}</td></tr>
    @endforeach
    </tbody>
</table>
@endif
</body>
</html>
