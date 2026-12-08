<!doctype html>
<html lang="{{ $locale }}">
<head>
<meta charset="utf-8">
<title>{{ __('documents.warranty_certificate', [], $locale) }}</title>
@include('pdf.partials.styles')
</head>
<body>
@include('pdf.partials.brand')
<h1>{{ __('documents.warranty_certificate', [], $locale) }}</h1>
<p class="mono">{{ __('documents.number', [], $locale) }}: {{ $number }}</p>
@if ($customer)
    <p>{{ $customer }}</p>
@endif
<p>{{ __('documents.delivered_on', [], $locale) }}: {{ $delivered }}</p>
@foreach ($lines as $line)
    <table>
        <thead><tr><th colspan="3">{{ $line['name'] }}@if ($line['size']) · <span class="mono">{{ $line['size'] }}</span>@endif @foreach ($line['options'] as $option)<br><span class="small">{{ $option }}</span>@endforeach</th></tr>
        <tr><th>{{ __('documents.component', [], $locale) }}</th><th>{{ __('documents.warranty_period', [], $locale) }}</th><th>{{ __('documents.valid_until', [], $locale) }}</th></tr></thead>
        <tbody>
        @foreach ($line['terms'] as $term)
            <tr><td>{{ __('documents.components.'.$term['component'], [], $locale) }}</td><td>{{ $term['months'] }} {{ __('documents.months', [], $locale) }}</td><td>{{ $term['until'] }}</td></tr>
        @endforeach
        </tbody>
    </table>
@endforeach
<img src="{{ $qr }}" alt="{{ $number }}" width="70" height="70" align="right">
<h2>{{ __('documents_blocks.warranty.excluded_title', [], $locale) }}</h2>
<p class="muted">{{ __('documents_blocks.warranty.excluded', [], $locale) }}</p>
<p class="muted">{{ __('documents.warranty_legal_note', [], $locale) }}</p>
<p class="muted">{{ __('documents_blocks.warranty.service', [], $locale) }}</p>
@include('pdf.partials.business')
</body>
</html>
