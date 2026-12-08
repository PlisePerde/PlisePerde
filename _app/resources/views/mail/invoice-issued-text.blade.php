{!! __('invoice_mail.heading.'.$kind, [], $locale) !!}

{!! __('invoice_mail.body', [], $locale) !!}

{!! __('invoice_mail.number', [], $locale) !!}: {!! $documentNumber !!}
{!! __('invoice_mail.order', [], $locale) !!}: {!! $orderNumber !!}
{!! __('invoice_mail.amount', [], $locale) !!}: {!! $amount !!}

@if ($attached)
{!! __('invoice_mail.attached', [], $locale) !!}

@endif
{!! __($forMember ? 'invoice_mail.member_link' : 'invoice_mail.guest_link', [], $locale) !!}

{!! __($forMember ? 'invoice_mail.view_invoices' : 'invoice_mail.view_order', [], $locale) !!}: {!! $link !!}

{!! $brand !!}
