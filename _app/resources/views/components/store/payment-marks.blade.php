@props(['marks' => []])

@if ($marks !== [])
    <ul role="list" {{ $attributes->class('flex flex-wrap items-center gap-3') }} aria-label="{{ __('store.payment_marks') }}" data-payment-marks>
        @foreach ($marks as $mark)
            <li><img src="{{ $mark['image']->thumb }}" alt="{{ $mark['alt'] }}" @if (filled($mark['alt'])) title="{{ $mark['alt'] }}" @endif width="{{ $mark['image']->width }}" height="{{ $mark['image']->height }}" loading="lazy" decoding="async" class="h-8 w-auto object-contain"></li>
        @endforeach
    </ul>
@endif
