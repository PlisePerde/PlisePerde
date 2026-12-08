{!! __('automation_mail.bank_transfer_reminder.heading', [], $locale) !!}

{!! __('automation_mail.bank_transfer_reminder.body', ['number' => $number], $locale) !!}

{!! __('mail.bank_transfer.holder', [], $locale) !!}: {!! $account['account_holder'] !!}
IBAN: {!! $account['iban'] !!}
{!! __('mail.bank_transfer.amount', [], $locale) !!}: {!! $amount !!}
{!! __('mail.bank_transfer.reference', [], $locale) !!}: {!! $number !!}
@if ($due)
{!! __('mail.bank_transfer.due', [], $locale) !!}: {!! $due !!}
@endif

{!! __('automation_mail.bank_transfer_reminder.note', [], $locale) !!}

{!! __('mail.order.view', [], $locale) !!}: {!! $link !!}

{!! $brand !!}
@if ($whatsappReceiptLink)

{!! __('bank_transfer_whatsapp.link', [], $locale) !!}: {!! $whatsappReceiptLink !!}
@endif
