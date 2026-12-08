<!doctype html>
<html lang="{{ $locale }}">
<head>
<meta charset="utf-8">
<title>{{ __('documents.delivery_receipt.title', [], $locale) }}</title>
@include('pdf.partials.styles')
</head>
<body>
@include('pdf.partials.brand')
<h1>{{ __('documents.delivery_receipt.title', [], $locale) }}</h1>
@if ($number)
    <p class="mono">{{ __('documents.number', [], $locale) }}: {{ $number }}</p>
@endif
<p>{{ $name }}</p>
<p class="muted">{{ __('documents.delivery_receipt.confirmed_at', [], $locale) }}: {{ $confirmedAt }}</p>
<p class="muted">{{ __('documents.delivery_receipt.method.'.$method, [], $locale) }}@if ($signer): {{ $signer }}@endif</p>
@if ($signature)
    <p class="muted">{{ __('documents.delivery_receipt.signature', [], $locale) }}</p>
    <img src="{{ $signature }}" alt="" style="width:60mm;border:1px solid #d4d4d4">
@endif
@if ($items !== [])
    <table>
        <thead><tr><th>{{ __('documents.delivery_receipt.checklist', [], $locale) }}</th><th>{{ __('documents.delivery_receipt.checked', [], $locale) }}</th></tr></thead>
        <tbody>
        @foreach ($items as $item)
            <tr><td>{{ $item['label'] }}</td><td>{{ ($item['not_applicable'] ?? false) ? __('documents.delivery_receipt.not_applicable', ['reason' => $item['reason']], $locale) : ($item['checked'] ? '✓' : '—') }}</td></tr>
        @endforeach
        </tbody>
    </table>
@endif
@include('pdf.partials.business')
</body>
</html>
