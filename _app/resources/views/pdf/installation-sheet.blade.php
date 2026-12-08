<!doctype html>
<html lang="{{ $locale }}">
<head>
<meta charset="utf-8">
<title>{{ __('documents_blocks.installation.title', [], $locale) }}</title>
@include('pdf.partials.styles')
</head>
<body>
@include('pdf.partials.brand')
<h1>{{ __('documents_blocks.installation.title', [], $locale) }}</h1>
<table class="plain">
@if ($number)
<tr><td>{{ __('documents.number', [], $locale) }}</td><td class="mono">{{ $number }}</td></tr>
@endif
<tr><td>{{ __('documents_blocks.installation.kind', [], $locale) }}</td><td>{{ $kind }}</td></tr>
@if ($scheduled)
<tr><td>{{ __('documents_blocks.installation.scheduled', [], $locale) }}</td><td>{{ $scheduled }}</td></tr>
@endif
<tr><td>{{ __('documents_blocks.customer.title', [], $locale) }}</td><td>{{ $name }}</td></tr>
<tr><td>{{ __('documents_blocks.customer.phone', [], $locale) }}</td><td class="mono">{{ $phone }}</td></tr>
@if ($address !== '')
<tr><td>{{ __('documents_blocks.installation.address', [], $locale) }}</td><td>{{ $address }}</td></tr>
@endif
@if ($directions !== '')
<tr><td>{{ __('documents_blocks.installation.directions', [], $locale) }}</td><td>{{ $directions }}</td></tr>
@endif
</table>
@if ($items !== [])
<table>
    <thead><tr><th>{{ __('documents_blocks.line.no', [], $locale) }}</th><th>{{ __('documents.product', [], $locale) }}</th><th>{{ __('documents.size', [], $locale) }}</th><th>{{ __('documents.quantity', [], $locale) }}</th></tr></thead>
    <tbody>
    @foreach ($items as $item)
        <tr><td>{{ $item['line_no'] }}</td><td>{{ $item['name'] }}@foreach ($item['options'] as $option)<br><span class="muted small">{{ $option }}</span>@endforeach</td><td class="mono">{{ $item['size'] ?? '—' }}</td><td>{{ $item['quantity'] }}</td></tr>
    @endforeach
    </tbody>
</table>
@endif
<p style="margin-top:16mm">{{ __('documents_blocks.installation.signature', [], $locale) }}: ______________________</p>
</body>
</html>
