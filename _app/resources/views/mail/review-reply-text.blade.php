{!! __('review_mail.reply.heading', [], $locale) !!}

{!! $brand !!}: {!! $reply !!}
@if ($link !== null)

{!! __('review_mail.reply.action', [], $locale) !!}: {!! $link !!}
@endif

{!! __('review_mail.reply.footer', ['brand' => $brand], $locale) !!}
