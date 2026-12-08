<x-mail.layout :locale="$locale" :brand="$brand">
<x-slot:title>{{ __('mail.review_invite.subject', [], $locale) }}</x-slot:title>
<h1 style="margin:0 0 16px;font-size:22px;line-height:1.3">{{ __('mail.review_invite.heading', [], $locale) }}</h1>
<p style="margin:0 0 8px;font-size:15px;line-height:1.6">{{ __('mail.review_invite.body', [], $locale) }}</p>
<x-mail.button :url="$link" :label="__('mail.review_invite.action', [], $locale)" />
<x-slot:footer>{{ __('mail.review_invite.footer', ['brand' => $brand], $locale) }} <a href="{{ $unsubscribeLink }}" style="color:#525252">{{ __('review_mail.invite.unsubscribe', [], $locale) }}</a></x-slot:footer>
</x-mail.layout>
