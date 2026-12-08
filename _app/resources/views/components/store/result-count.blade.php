@props(['shown' => null, 'total', 'loading' => false])

@php
    $total = max(0, (int) $total);
    $locale = app()->getLocale();
    $formattedTotal = \Illuminate\Support\Number::format($total, locale: $locale);
    $shownCount = $shown === null ? $total : min(max(0, (int) $shown), $total);
    $partial = $shown !== null && $shownCount < $total;
    $text = $loading
        ? __('shopping.result_count.loading')
        : ($partial
            ? trans_choice('shopping.result_count.range', $total, ['shown' => \Illuminate\Support\Number::format($shownCount, locale: $locale), 'count' => $formattedTotal])
            : trans_choice('shopping.result_count.all', $total, ['count' => $formattedTotal]));
@endphp

{{-- "X of Y products": one sentence in a polite, atomic live region so a filter or sort change is announced once; busy while results reload. --}}
<p {{ $attributes->class('text-sm text-text-muted') }} role="status" aria-live="polite" aria-atomic="true" @if ($loading) aria-busy="true" @endif data-result-count data-total="{{ $total }}">{{ $text }}</p>
