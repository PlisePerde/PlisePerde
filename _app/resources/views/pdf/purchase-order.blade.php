<!doctype html>
<html lang="{{ $locale }}">
<head>
<meta charset="utf-8">
<title>{{ __('admin_operations.purchase_document.title', [], $locale) }} {{ $number }}</title>
@include('pdf.partials.styles')
</head>
<body>
@include('pdf.partials.brand')
<h1>{{ __('admin_operations.purchase_document.title', [], $locale) }}</h1>
<p class="mono">{{ $number }} · {{ $date }}</p>
<p>{{ $supplier['name'] }}@if ($supplier['contact'])<br>{{ $supplier['contact'] }}@endif @if ($supplier['tax_number'])<br>{{ $supplier['tax_office'] }} {{ $supplier['tax_number'] }}@endif</p>
@if ($deliveryAddress)
<p><strong>{{ __('admin_operations.purchase_document.delivery_address', [], $locale) }}</strong><br>{{ $deliveryAddress }}</p>
@endif
@if ($paymentTerms)
<p><strong>{{ __('admin_operations.purchase_document.payment_terms', [], $locale) }}</strong><br>{{ $paymentTerms }}</p>
@endif
<table>
    <thead><tr><th>#</th><th>{{ __('admin_operations.purchase_document.material', [], $locale) }}</th><th>{{ __('admin_operations.purchase_document.quantity', [], $locale) }}</th><th>{{ __('admin_operations.purchase_document.expected', [], $locale) }}</th><th>{{ __('admin_operations.purchase_document.amount', [], $locale) }}</th></tr></thead>
    <tbody>
    @foreach ($lines as $line)
        <tr><td>{{ $line['no'] }}</td><td>{{ $line['name'] }}<br><span class="mono muted">{{ $line['code'] }}@if ($line['supplier_sku']) · {{ $line['supplier_sku'] }}@endif</span></td><td class="mono">{{ $line['quantity'] }}</td><td>{{ $line['expected'] }}</td><td class="mono">{{ $line['total'] }}</td></tr>
    @endforeach
    </tbody>
</table>
<p class="mono">{{ __('admin_operations.purchase_document.total', [], $locale) }}: {{ $total }}</p>
<div class="keep-together">
@include('pdf.partials.business')
</div>
</body>
</html>
