<x-mail.layout :locale="$locale" :brand="$brand">
<x-slot:title>{{ __('admin_operations.purchase_mail.subject', ['number' => $number, 'brand' => $brand], $locale) }}</x-slot:title>
<p style="margin:0 0 8px;font-size:15px;line-height:1.6">{{ __('admin_operations.purchase_mail.body', ['number' => $number], $locale) }}</p>
<x-slot:footer>{{ $brand }}</x-slot:footer>
</x-mail.layout>
