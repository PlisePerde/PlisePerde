<!doctype html>
<html lang="{{ $locale }}">
<head>
<meta charset="utf-8">
<title>{{ __('documents.production_sheet', [], $locale) }}</title>
@include('pdf.partials.styles', ['size' => '9.5pt'])
</head>
<body>
@include('pdf.partials.brand')
<h1>{{ __('documents.production_sheet', [], $locale) }}</h1>
<img src="{{ $qr }}" alt="{{ $number }}" width="70" height="70" align="right">
<p class="mono">{{ __('documents.number', [], $locale) }}: {{ $number }}</p>
@if ($customer !== [])
    <p>@foreach ($customer as $line){{ $line }}<br>@endforeach</p>
@endif
@if ($note)
    <p><strong>{{ __('documents_blocks.order.note', [], $locale) }}:</strong> {{ $note }}</p>
@endif
@if ($total)
    <p>{{ __('documents.total', [], $locale) }}: {{ $total }}</p>
@endif
@forelse ($jobs as $job)
    <div class="keep-together">
    <table>
        @if ($job['reprint'])
            <caption><strong>{{ __('documents_blocks.production.reprint', [], $locale) }}</strong></caption>
        @endif
        <thead><tr><th colspan="2">{{ __('documents_blocks.line.no', [], $locale) }} {{ $job['line_no'] }} · {{ $job['name'] }} · <span class="mono">{{ $job['size'] ?? '—' }}</span> · {{ __('documents.quantity', [], $locale) }}: {{ $job['quantity'] }}@if ($job['due']) · {{ __('documents.due', [], $locale) }}: {{ $job['due'] }}@endif @if ($job['price']) · {{ $job['price'] }}@endif</th></tr></thead>
        <tbody>
        <tr><td>{{ __('documents_blocks.production.job', [], $locale) }}</td><td class="mono">{{ $job['job'] }}</td></tr>
        @foreach ($job['options'] as $option)
            <tr><td colspan="2">{{ $option }}</td></tr>
        @endforeach
        @if ($job['recipe_missing'])
            <tr><td colspan="2"><strong>{{ __('cutsheet.no_recipe', [], $locale) }}</strong></td></tr>
        @endif
        @foreach ($job['outputs'] as $output)
            <tr><td>{{ $output['label'] ?? $output['key'] }}</td><td class="mono">{{ $output['value'] }}@if (isset($output['tolerance_mm'])) ± {{ $output['tolerance_mm'] }} mm @endif</td></tr>
        @endforeach
        @if ($job['holes'])
            <tr><td>{{ __('cutsheet.holes', [], $locale) }}</td><td class="mono">{{ implode(' · ', $job['holes']) }} mm</td></tr>
        @endif
        @foreach ($job['materials'] as $material)
            <tr><td>{{ __('cutsheet.material', [], $locale) }}: {{ $material['name'] }}</td><td class="mono">{{ $material['code'] }} · {{ $material['readable'] }}</td></tr>
        @endforeach
        @if ($job['lots'] !== [])
            <tr><td>{{ __('documents_blocks.production.lot', [], $locale) }}</td><td class="mono">{{ implode(' · ', $job['lots']) }}</td></tr>
        @endif
        <tr><td>{{ __('documents_blocks.production.note', [], $locale) }}</td><td style="height:10mm"></td></tr>
        <tr><td>{{ __('documents_blocks.production.barcode', [], $locale) }}</td><td><img src="{{ $job['barcode'] }}" alt="{{ $job['barcode_text'] }}" width="300" height="36"><br><span class="mono small">{{ $job['barcode_text'] }}</span></td></tr>
        @if ($job['qr'] !== null)
            <tr><td>{{ __('documents_blocks.production.open_job', [], $locale) }}</td><td><img src="{{ $job['qr'] }}" alt="{{ __('documents_blocks.production.open_job', [], $locale) }}" width="96" height="96"></td></tr>
        @endif
        </tbody>
    </table>
    </div>
@empty
    <p class="muted">{{ __('documents_blocks.production.no_jobs', [], $locale) }}</p>
@endforelse
</body>
</html>
