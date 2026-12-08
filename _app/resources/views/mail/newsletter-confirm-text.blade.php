{!! __('newsletter.mail.heading', [], $locale) !!}

{!! trans_choice('newsletter.mail.body', (int) $hours, ['hours' => $hours], $locale) !!}

{!! $url !!}

{!! $brand !!}
