{!! __('mail.summary.title', [], $locale) !!}
@foreach ($summary['lines'] as $line)
{!! $line['quantity'] !!} × {!! $line['name'] !!}@if ($line['size']) ({!! $line['size'] !!})@endif: {!! $line['total'] !!}
@endforeach
@foreach ($summary['totals'] as $total)
{!! $total['label'] !!}: {!! $total['amount'] !!}
@endforeach
