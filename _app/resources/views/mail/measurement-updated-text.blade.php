{!! __('measurement.mail.heading', [], $locale) !!}

{!! __('measurement.mail.body', ['number' => $number], $locale) !!}

@foreach ($lines as $line)
{!! $line['name'] !!}: {!! $line['from'] !!} → {!! $line['to'] !!}
@endforeach

{!! __('measurement.mail.'.$state, ['amount' => $difference], $locale) !!}

{!! __('mail.order.view', [], $locale) !!}: {!! $link !!}

{!! $brand !!}
