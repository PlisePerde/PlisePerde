{!! __('review_mail.store_reply.heading', [], $locale) !!}

{!! $brand !!}: {!! $reply !!}
@if ($link !== null)

{!! __('review_mail.store_reply.action', [], $locale) !!}: {!! $link !!}
@endif

{!! __('review_mail.store_reply.footer', ['brand' => $brand], $locale) !!}
