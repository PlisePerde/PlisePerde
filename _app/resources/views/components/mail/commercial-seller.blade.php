@php
    $values = app(\App\Services\Legal\SellerPlaceholders::class)->values();
    $seller = array_filter([$values['{seller.title}'], $values['{seller.address}'], $values['{seller.kep}']], static fn (string $value): bool => trim($value) !== '');
@endphp
@if ($seller !== [])
<br><span data-commercial-seller>{{ implode(' · ', $seller) }}</span>
@endif
