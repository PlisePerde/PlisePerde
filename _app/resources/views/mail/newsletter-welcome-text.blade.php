{!! __('optional_mail.newsletter_welcome.heading', [], $locale) !!}

{!! __('optional_mail.newsletter_welcome.body', [], $locale) !!}

{!! $brand !!}
@php($sellerValues = app(\App\Services\Legal\SellerPlaceholders::class)->values())
{!! implode(' · ', array_filter([$sellerValues['{seller.title}'], $sellerValues['{seller.address}'], $sellerValues['{seller.kep}']])) !!}

{!! __('optional_mail.newsletter_welcome.unsubscribe', [], $locale) !!}: {!! $unsubscribeLink !!}
