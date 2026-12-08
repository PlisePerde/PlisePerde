<x-mail.layout :locale="$locale" :brand="$brand">
<x-slot:title>{{ __('review_mail.question.subject', [], $locale) }}</x-slot:title>
<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3">{{ __('review_mail.question.heading', [], $locale) }}</h1>
<p style="margin:0 0 8px;font-size:15px;line-height:1.6">{{ $question }}</p>
<p style="margin:0 0 8px;font-size:15px;line-height:1.6"><strong>{{ $brand }}:</strong> {{ $answer }}</p>
@if ($link !== null)
<p style="margin:24px 0 0"><a href="{{ $link }}" style="display:inline-block;padding:12px 24px;background:{{ app(\App\Services\Appearance\BrandColour::class)->primary() }};color:#ffffff;text-decoration:none;font-size:15px">{{ __('review_mail.question.action', [], $locale) }}</a></p>
@endif
<x-slot:footer>{{ __('review_mail.question.footer', ['brand' => $brand], $locale) }}</x-slot:footer>
</x-mail.layout>
