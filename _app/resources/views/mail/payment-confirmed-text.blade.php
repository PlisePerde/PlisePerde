{!! __('automation_mail.payment_confirmed.heading', [], $locale) !!}

{!! __('automation_mail.payment_confirmed.body', ['number' => $number, 'amount' => $amount], $locale) !!}

{!! __('mail.order.view', [], $locale) !!}: {!! $link !!}

@include('mail.partials.order-summary-text')

{!! $brand !!}
