{!! __('mail.appointment.subject.'.$event, [], $locale) !!}

{!! __('mail.appointment.hello', ['name' => $name], $locale) !!}

{!! __('mail.appointment.body.'.$event, ['kind' => __('mail.appointment.kind.'.$kind, [], $locale)], $locale) !!}
@if ($when)

{!! $when !!}
@endif

{!! $brand !!}
