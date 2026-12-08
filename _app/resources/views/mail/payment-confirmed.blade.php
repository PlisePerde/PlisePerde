<x-mail.layout :locale="$locale" :brand="$brand">
<x-slot:title>{{ __('automation_mail.payment_confirmed.subject', ['number' => $number], $locale) }}</x-slot:title>
<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3">{{ __('automation_mail.payment_confirmed.heading', [], $locale) }}</h1>
<p style="margin:0 0 16px;font-size:15px;line-height:1.6">{{ __('automation_mail.payment_confirmed.body', ['number' => $number, 'amount' => $amount], $locale) }}</p>
<x-mail.order-summary :summary="$summary" :locale="$locale" />
<x-mail.button :url="$link" :label="__('mail.order.view', [], $locale)" />
<x-slot:footer>{{ __('mail.order.footer', ['brand' => $brand], $locale) }}</x-slot:footer>
</x-mail.layout>
