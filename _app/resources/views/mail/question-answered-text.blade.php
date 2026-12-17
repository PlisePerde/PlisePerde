{!! __('review_mail.question.heading', [], $locale) !!}

{!! $question !!}

{!! $brand !!}: {!! $answer !!}
@if ($link !== null)

{!! __($texts.'.action', [], $locale) !!}: {!! $link !!}
@endif

{!! __($texts.'.footer', ['brand' => $brand], $locale) !!}
