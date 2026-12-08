{!! __('mail.abandoned_cart.heading', [], $locale) !!}

{!! __('mail.abandoned_cart.body', [], $locale) !!}

@if ($codeLine)
{!! $codeLine !!}

@endif
{!! __('mail.abandoned_cart.action', [], $locale) !!}: {!! $link !!}

{!! $brand !!}
@php($sellerValues = app(\App\Services\Legal\SellerPlaceholders::class)->values())
{!! implode(' · ', array_filter([$sellerValues['{seller.title}'], $sellerValues['{seller.address}'], $sellerValues['{seller.kep}']])) !!}

{!! __('mail.abandoned_cart.unsubscribe', [], $locale) !!}: {!! $unsubscribeLink !!}
