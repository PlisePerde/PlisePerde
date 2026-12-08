{!! __('mail.otp.heading', [], $locale) !!}

{!! trans_choice('mail.otp.body', $minutes, ['minutes' => $minutes], $locale) !!}

{!! $code !!}

@if ($link)
{!! $link !!}

@endif
{!! __('mail.otp.ignore', [], $locale) !!}

{!! $brand !!}
