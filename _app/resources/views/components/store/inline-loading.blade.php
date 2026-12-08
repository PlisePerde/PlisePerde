@props(['state' => 'active', 'text' => null])

@php
    $state = in_array($state, ['active', 'finished', 'error'], true) ? $state : 'active';
    $text ??= __('overlays.loading.'.$state);
@endphp

{{-- A status line for work that runs beside a control (design-system.md §8): active, finished or failed. It is a live region, so a change of state is read out politely; a failure is announced at once. --}}
<div {{ $attributes->class(['flex min-w-0 items-center gap-2 text-sm', 'text-text-body' => $state === 'active', 'text-success' => $state === 'finished', 'text-danger' => $state === 'error']) }} data-inline-loading="{{ $state }}" role="{{ $state === 'error' ? 'alert' : 'status' }}" aria-live="{{ $state === 'error' ? 'assertive' : 'polite' }}">
    @if ($state === 'finished')
        <x-store.icon name="check-circle" size="sm" />
    @elseif ($state === 'error')
        <x-store.icon name="exclamation-circle" size="sm" />
    @else
        <x-store.spinner />
    @endif
    <span class="min-w-0 break-words">{{ $text }}</span>
</div>
