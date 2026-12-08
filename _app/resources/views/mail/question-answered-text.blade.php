{!! __('review_mail.question.heading', [], $locale) !!}

{!! $question !!}

{!! $brand !!}: {!! $answer !!}
@if ($link !== null)

{!! __('review_mail.question.action', [], $locale) !!}: {!! $link !!}
@endif

{!! __('review_mail.question.footer', ['brand' => $brand], $locale) !!}
