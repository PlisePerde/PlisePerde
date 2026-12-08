{!! __('mail.order.'.$status.'.heading', [], $locale) !!}

{!! __('mail.order.'.$status.'.body', ['number' => $number], $locale) !!}

@if (($promised ?? null) !== null)
{!! $promised !!}

@endif
@if (($refundNotice ?? null) !== null)
{!! $refundNotice !!}

@endif
@if (($tracking ?? null) !== null)
{!! $tracking !!}

@endif
@if (($summary ?? null) !== null)
@include('mail.partials.order-summary-text')

@endif
@if ($withdrawalExempt)
{!! __('mail.order.withdrawal_exempt', [], $locale) !!}

@endif
@foreach ($withdrawalLines as $line)
- {!! $line['text'] !!}
@endforeach
{!! __('mail.order.view', [], $locale) !!}: {!! $link !!}

{!! $brand !!}
