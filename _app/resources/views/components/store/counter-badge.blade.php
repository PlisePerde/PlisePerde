@props(['count' => 0, 'max' => 99, 'label' => null, 'position' => 'inline', 'tone' => 'danger', 'dot' => false, 'hideZero' => true, 'live' => false])

@php
    $count = max(0, (int) $count);
    $capped = $count > $max;
    $text = $capped ? $max.'+' : (string) $count;
    $name = $label ?? ($dot ? __('media.unread_dot') : ($capped ? __('media.count_more', ['max' => $max]) : trans_choice('media.count_notifications', $count, ['count' => $count])));
    $positions = [
        'inline' => 'relative',
        'top-end' => 'absolute -top-1.5 -end-1.5',
        'top-start' => 'absolute -top-1.5 -start-1.5',
        'bottom-end' => 'absolute -bottom-1.5 -end-1.5',
        'bottom-start' => 'absolute -bottom-1.5 -start-1.5',
    ];
    $tones = [
        'danger' => 'bg-danger text-text-inverse',
        'primary' => 'bg-action-primary text-action-primary-fg',
        'neutral' => 'bg-text-strong text-text-inverse',
    ];
    $shape = $dot ? 'size-2.5' : 'min-w-5 px-1 h-5';
    $visible = $dot || ! ($hideZero && $count === 0);
@endphp

{{-- The count of unread things on an icon or a menu item (design-system.md §8): over the maximum it reads "99+", at zero it hides, and the spoken name comes from the language files. The parent of an absolutely placed badge is relative. --}}
@if ($visible)
    <span @if ($live) role="status" @endif {{ $attributes->class(['inline-flex items-center justify-center text-xs font-semibold leading-none tabular-nums', $shape, $positions[$position] ?? $positions['inline'], $tones[$tone] ?? $tones['danger']]) }} data-counter-badge>
        @unless ($dot)<span aria-hidden="true">{{ $text }}</span>@endunless
        <span class="sr-only">{{ $name }}</span>
    </span>
@elseif ($live)
    <span role="status" class="sr-only" data-counter-badge-empty></span>
@endif
