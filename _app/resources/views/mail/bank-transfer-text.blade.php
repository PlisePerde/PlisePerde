{!! __('mail.bank_transfer.heading', [], $locale) !!}

{!! __('mail.bank_transfer.body', ['number' => $number], $locale) !!}

{!! __('mail.bank_transfer.bank', [], $locale) !!}: {!! $account['bank_name'] !!}
{!! __('mail.bank_transfer.holder', [], $locale) !!}: {!! $account['account_holder'] !!}
IBAN: {!! $account['iban'] !!}
{!! __('mail.bank_transfer.amount', [], $locale) !!}: {!! $amount !!}
{!! __('mail.bank_transfer.reference', [], $locale) !!}: {!! $number !!}
@if ($due)
{!! __('mail.bank_transfer.due', [], $locale) !!}: {!! $due !!}
@endif

{!! __('mail.bank_transfer.note', [], $locale) !!}

{!! __('mail.order.view', [], $locale) !!}: {!! $link !!}

{!! $brand !!}
@if ($whatsappReceiptLink)

{!! __('bank_transfer_whatsapp.link', [], $locale) !!}: {!! $whatsappReceiptLink !!}
@endif
