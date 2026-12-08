<!doctype html>
<html lang="{{ $locale }}">
<head>
<meta charset="utf-8">
<title>{{ __('documents_extra.barcode_labels.title', [], $locale) }}</title>
@include('pdf.partials.styles', ['size' => '9pt', 'margin' => '6mm'])
<style>
@page { margin: {{ $single ? '4mm' : '10mm' }}; }
table { width: 100%; border-collapse: collapse; }
td { border: 1px solid #d4d4d4; padding: 3mm; text-align: left; vertical-align: top; width: 50%; }
.single td { border: 0; padding: 0; width: 100%; }
.name { font-weight: bold; margin: 0 0 1mm; }
.muted { color: #525252; margin: 0; }
.code { margin: 1mm 0 0; letter-spacing: 1px; }
</style>
</head>
<body>
<table class="{{ $single ? 'single' : 'sheet' }}">
@foreach (array_chunk($labels, $columns) as $row)
    <tr>
    @foreach ($row as $label)
        <td>
            <p class="muted">{{ $identity['name'] }}</p>
            <p class="name">{{ $label['name'] }}</p>
            @if ($label['size'])<p class="muted mono">{{ __('documents.size', [], $locale) }}: {{ $label['size'] }}</p>@endif
            @if ($label['quantity'])<p class="muted">{{ __('documents.quantity', [], $locale) }}: {{ $label['quantity'] }}</p>@endif
            <img src="{{ $label['barcode'] }}" alt="{{ $label['sku'] }}" width="220" height="50">
            <p class="code mono">{{ $label['sku'] }}</p>
        </td>
    @endforeach
    @if (count($row) < $columns)<td></td>@endif
    </tr>
@endforeach
</table>
</body>
</html>
