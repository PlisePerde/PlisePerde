<!doctype html>
<html lang="{{ $locale }}">
<head>
<meta charset="utf-8">
<title>{{ __('documents.order_summary', [], $locale) }}</title>
@include('pdf.partials.styles', ['size' => '9.5pt', 'margin' => '12mm 16mm'])
</head>
<body>
@include('pdf.partials.brand')
<h1>{{ __('documents.order_summary', [], $locale) }}</h1>
<img src="{{ $qr }}" alt="{{ $number }}" width="70" height="70" align="right">
<table class="plain" style="width:70%;margin-top:0">
<tr><td>{{ __('documents.number', [], $locale) }}</td><td class="mono">{{ $number }}</td></tr>
<tr><td>{{ __('documents_blocks.order.date', [], $locale) }}</td><td>{{ $date }}</td></tr>
<tr><td>{{ __('documents_blocks.order.status', [], $locale) }}</td><td>{{ $status }}</td></tr>
<tr><td>{{ __('documents_blocks.order.payment', [], $locale) }}</td><td>{{ $payment }}@if ($installments) · {{ __('documents_blocks.order.installments', [], $locale) }}: {{ $installments }}@endif</td></tr>
@if ($note)
<tr><td>{{ __('documents_blocks.order.note', [], $locale) }}</td><td>{{ $note }}</td></tr>
@endif
</table>
@if ($customer)
<h2>{{ __('documents_blocks.customer.title', [], $locale) }}</h2>
<p>{{ $customer['name'] }}<br>
@if ($customer['phone'])<span class="muted">{{ __('documents_blocks.customer.phone', [], $locale) }}: <span class="mono">{{ $customer['phone'] }}</span></span><br>@endif
@if ($customer['email'])<span class="muted">{{ __('documents_blocks.customer.email', [], $locale) }}: {{ $customer['email'] }}</span><br>@endif
@if ($customer['address'])<span class="muted">{{ __('documents_blocks.customer.address', [], $locale) }}: {{ $customer['address'] }}</span>@endif</p>
@endif
<table>
    <colgroup><col style="width:5%"><col><col style="width:17%"><col style="width:6%"><col style="width:14%"><col style="width:14%"></colgroup>
    <thead><tr><th>{{ __('documents_blocks.line.no', [], $locale) }}</th><th>{{ __('documents.product', [], $locale) }}</th><th>{{ __('documents.size', [], $locale) }}</th><th>{{ __('documents.quantity', [], $locale) }}</th><th>{{ __('documents_blocks.line.unit_price_'.($prices_include_tax ? 'gross' : 'net'), [], $locale) }}</th><th>{{ __('documents_blocks.line.total_'.($prices_include_tax ? 'gross' : 'net'), [], $locale) }}</th></tr></thead>
    <tbody>
    @foreach ($items as $item)
        <tr>
            <td>{{ $item['no'] }}</td>
            <td>{{ $item['name'] }}@if ($item['options'] !== [])<br><span class="muted small">{{ implode(' · ', $item['options']) }}</span>@endif</td>
            <td style="white-space:nowrap">{{ $item['size'] ?? '—' }}</td>
            <td>{{ $item['quantity'] }}</td>
            <td class="right">{{ $item['unit_price'] }}</td>
            <td class="right">{{ $item['total'] }}@if ($item['discount'])<br><span class="muted small">{{ __('documents_blocks.line.discount', [], $locale) }}: {{ $item['discount'] }}</span>@endif</td>
        </tr>
    @endforeach
    </tbody>
</table>
<table class="totals">
<tr><td>{{ __('documents_blocks.totals.subtotal', [], $locale) }}</td><td class="right">{{ $totals['subtotal'] }}</td></tr>
@if ($totals['discount'])
<tr><td>{{ __('documents_blocks.totals.discount', [], $locale) }}</td><td class="right">{{ $totals['discount'] }}</td></tr>
@endif
<tr><td>{{ __('documents_blocks.totals.shipping', [], $locale) }}</td><td class="right">{{ $totals['shipping'] }}</td></tr>
<tr><td>{{ __('documents_blocks.totals.tax_base', [], $locale) }}</td><td class="right">{{ $totals['tax_base'] }}</td></tr>
@foreach ($totals['vat'] as $vat)
<tr><td>{{ __('documents_blocks.totals.vat', ['rate' => $vat['rate']], $locale) }}</td><td class="right">{{ $vat['amount'] }}</td></tr>
@endforeach
<tr><td><strong>{{ __('documents_blocks.totals.total', [], $locale) }}</strong></td><td class="right"><strong>{{ $totals['total'] }}</strong></td></tr>
</table>
<div class="keep-together">
@if ($shipments)
<h2>{{ __('documents_blocks.shipping.title', [], $locale) }} · {{ __('documents_blocks.shipping.parcels', [], $locale) }}: {{ $shipments['parcels'] }}</h2>
<table>
    <thead><tr><th>{{ __('documents.carrier', [], $locale) }}</th><th>{{ __('documents_extra.delivery_note.tracking', [], $locale) }}</th><th>{{ __('documents_blocks.shipping.weight', [], $locale) }}</th></tr></thead>
    <tbody>
    @foreach ($shipments['rows'] as $row)
        <tr><td>{{ $row['carrier'] }}</td><td class="mono">{{ $row['tracking'] }}</td><td>{{ $row['weight'] ?? '—' }}</td></tr>
    @endforeach
    </tbody>
</table>
@endif
<p class="muted">{{ __('documents.not_an_invoice', [], $locale) }}</p>
@include('pdf.partials.business')
</div>
</body>
</html>
