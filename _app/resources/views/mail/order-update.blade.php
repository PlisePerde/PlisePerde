<x-mail.layout :locale="$locale" :brand="$brand">
<x-slot:title>{{ $subjectLine }}</x-slot:title>
<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3">{{ $heading }}</h1>
<p style="margin:0 0 8px;font-size:15px;line-height:1.6">{{ $body }}</p>
<p style="margin:24px 0 0"><a href="{{ $link }}" style="display:inline-block;padding:12px 24px;background:{{ app(\App\Services\Appearance\BrandColour::class)->primary() }};color:#ffffff;text-decoration:none;font-size:15px">{{ __('mail.order.view', [], $locale) }}</a></p>
<x-slot:footer>{{ __('mail.order.footer', ['brand' => $brand], $locale) }}</x-slot:footer>
</x-mail.layout>
