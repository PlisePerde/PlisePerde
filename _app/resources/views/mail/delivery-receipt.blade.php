<x-mail.layout :locale="$locale" :brand="$brand">
<x-slot:title>{{ __('mail.delivery_receipt.subject', [], $locale) }}</x-slot:title>
<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3">{{ __('mail.delivery_receipt.subject', [], $locale) }}</h1>
<p style="margin:0 0 16px;font-size:15px;line-height:1.6">{{ __('mail.appointment.hello', ['name' => $name], $locale) }}</p>
<p style="margin:0;font-size:15px;line-height:1.6">{{ __('mail.delivery_receipt.body', [], $locale) }}</p>
@if ($warrantyUrl !== null)
<p style="margin:24px 0 0"><a href="{{ $warrantyUrl }}" style="display:inline-block;padding:12px 24px;background:{{ app(\App\Services\Appearance\BrandColour::class)->primary() }};color:#ffffff;text-decoration:none;font-size:15px">{{ __('service_visits.warranty_link', [], $locale) }}</a></p>
@endif
<x-slot:footer>{{ __('mail.customer_service', ['brand' => $brand], $locale) }}</x-slot:footer>
</x-mail.layout>
