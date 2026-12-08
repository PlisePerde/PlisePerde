<x-mail.layout :locale="$locale" :brand="$brand">
<x-slot:title>{{ __('mail.bank_transfer.subject', ['number' => $number], $locale) }}</x-slot:title>
<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3">{{ __('mail.bank_transfer.heading', [], $locale) }}</h1>
<p style="margin:0 0 16px;font-size:15px;line-height:1.6">{{ __('mail.bank_transfer.body', ['number' => $number], $locale) }}</p>
<table role="presentation" style="margin:0 0 16px;font-size:15px;line-height:1.6;border-collapse:collapse">
<tr><td style="padding:2px 16px 2px 0">{{ __('mail.bank_transfer.bank', [], $locale) }}</td><td><strong>{{ $account['bank_name'] }}</strong></td></tr>
<tr><td style="padding:2px 16px 2px 0">{{ __('mail.bank_transfer.holder', [], $locale) }}</td><td><strong>{{ $account['account_holder'] }}</strong></td></tr>
<tr><td style="padding:2px 16px 2px 0">IBAN</td><td><strong>{{ $account['iban'] }}</strong></td></tr>
<tr><td style="padding:2px 16px 2px 0">{{ __('mail.bank_transfer.amount', [], $locale) }}</td><td><strong>{{ $amount }}</strong></td></tr>
<tr><td style="padding:2px 16px 2px 0">{{ __('mail.bank_transfer.reference', [], $locale) }}</td><td><strong>{{ $number }}</strong></td></tr>
@if ($due)
<tr><td style="padding:2px 16px 2px 0">{{ __('mail.bank_transfer.due', [], $locale) }}</td><td><strong>{{ $due }}</strong></td></tr>
@endif
</table>
<p style="margin:0 0 8px;font-size:15px;line-height:1.6">{{ __('mail.bank_transfer.note', [], $locale) }}</p>
<x-mail.button :url="$link" :label="__('mail.order.view', [], $locale)" />
@if ($whatsappReceiptLink)
<p style="margin:16px 0 0;font-size:15px;line-height:1.6"><a href="{{ $whatsappReceiptLink }}" style="color:inherit">{{ __('bank_transfer_whatsapp.link', [], $locale) }}</a></p>
@endif
<x-slot:footer>{{ __('mail.order.footer', ['brand' => $brand], $locale) }}</x-slot:footer>
</x-mail.layout>
