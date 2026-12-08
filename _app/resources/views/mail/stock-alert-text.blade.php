{!! __('mail.stock.'.$key.'.heading', [], $locale) !!}

{!! __('mail.stock.'.$key.'.body', [], $locale) !!}

{!! __('mail.stock.'.$key.'.action', [], $locale) !!}: {!! $link !!}
@if ($cancelLink)

{!! __('mail.stock.cancel', [], $locale) !!}: {!! $cancelLink !!}
@endif

{!! $brand !!}
