{!! __('mail.delivery_receipt.subject', [], $locale) !!}

{!! __('mail.appointment.hello', ['name' => $name], $locale) !!}

{!! __('mail.delivery_receipt.body', [], $locale) !!}
@if ($warrantyUrl !== null)

{!! __('service_visits.warranty_link', [], $locale) !!}: {!! $warrantyUrl !!}
@endif

{!! $brand !!}
