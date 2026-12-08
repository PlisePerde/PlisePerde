<x-mail.layout :locale="$locale" :brand="$brand">
<x-slot:title>{{ __('invoice_mail.subject.'.$kind, ['order' => $orderNumber], $locale) }}</x-slot:title>
<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3">{{ __('invoice_mail.heading.'.$kind, [], $locale) }}</h1>
<p style="margin:0 0 16px;font-size:15px;line-height:1.6">{{ __('invoice_mail.body', [], $locale) }}</p>
<table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 16px;font-size:15px;line-height:1.6">
<tr><td class="m-muted" style="padding:0 16px 4px 0;color:#525252">{{ __('invoice_mail.number', [], $locale) }}</td><td style="padding:0 0 4px;font-weight:700">{{ $documentNumber }}</td></tr>
<tr><td class="m-muted" style="padding:0 16px 4px 0;color:#525252">{{ __('invoice_mail.order', [], $locale) }}</td><td style="padding:0 0 4px">{{ $orderNumber }}</td></tr>
<tr><td class="m-muted" style="padding:0 16px 0 0;color:#525252">{{ __('invoice_mail.amount', [], $locale) }}</td><td style="padding:0">{{ $amount }}</td></tr>
</table>
@if ($attached)
<p style="margin:0 0 8px;font-size:15px;line-height:1.6">{{ __('invoice_mail.attached', [], $locale) }}</p>
@endif
<p style="margin:0 0 8px;font-size:15px;line-height:1.6">{{ __($forMember ? 'invoice_mail.member_link' : 'invoice_mail.guest_link', [], $locale) }}</p>
<x-mail.button :url="$link" :label="__($forMember ? 'invoice_mail.view_invoices' : 'invoice_mail.view_order', [], $locale)" />
<x-slot:footer>{{ __('invoice_mail.footer', ['brand' => $brand], $locale) }}</x-slot:footer>
</x-mail.layout>
