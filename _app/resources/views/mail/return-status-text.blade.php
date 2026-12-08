{!! __('returns.mail.'.$step.'.heading', [], $locale) !!}

{!! __('returns.mail.'.$step.'.body', ['number' => $number], $locale) !!}
@if ($notice)

{!! $notice !!}
@endif
@foreach ($pieces as $piece)

{!! $piece !!}
@endforeach
@if ($note)

{!! __('returns.mail.note', [], $locale) !!} {!! $note !!}
@endif
@if ($code)

{!! __('returns.mail.code', [], $locale) !!} {!! $code !!}
@endif
@if (($carrier ?? null))

{!! __('returns.mail.carrier', [], $locale) !!} {!! $carrier !!}
@endif
@if (($address ?? null))

{!! __('returns.mail.address', [], $locale) !!} {!! $address !!}
@endif

{!! __('mail.order.view', [], $locale) !!}: {!! $link !!}

{!! $brand !!}
