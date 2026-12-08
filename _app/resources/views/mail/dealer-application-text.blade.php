{!! __('mail.dealer.'.$status.'.heading', ['name' => $name], $locale) !!}

{!! __('mail.dealer.'.$status.'.body', [], $locale) !!}
@if ($note)

{!! $note !!}
@endif
@if ($dealerCode)

{!! __('mail.dealer.code_line', ['code' => $dealerCode], $locale) !!}
@endif

{!! $brand !!}
