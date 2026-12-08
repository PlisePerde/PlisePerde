@props(['state' => 'loading', 'label' => null, 'initAction' => null, 'retryAction' => null, 'retrying' => false, 'reportUrl' => null, 'lines' => 3])

@php
    $state = in_array($state, ['loading', 'ready', 'error'], true) ? $state : 'loading';
    $label ??= __('states.async.loading');
@endphp

{{-- A part of a page that loads after the page (design-system.md §8): a placeholder of the same size while it loads, the content when it is ready and a retry block when it failed. The state is the server's: with Livewire the loading state calls initAction through wire:init (or is the placeholder() of a lazy component) and the action switches the state. --}}
<div aria-busy="{{ $state === 'loading' ? 'true' : 'false' }}" @if ($state === 'loading' && $initAction !== null) wire:init="{{ $initAction }}" @endif {{ $attributes }} data-async-region="{{ $state }}">
    @if ($state === 'loading')
        <p class="sr-only" role="status">{{ $label }}</p>
        @if (isset($placeholder))
            {{ $placeholder }}
        @else
            <div class="flex flex-col gap-title-desc" aria-hidden="true">
                @foreach (range(1, max(1, (int) $lines)) as $line)
                    <x-store.skeleton :class="$loop->last ? 'max-w-2/3' : ''" />
                @endforeach
            </div>
        @endif
    @elseif ($state === 'error')
        <x-store.retry-block :retry-action="$retryAction" :retrying="$retrying" :report-url="$reportUrl" />
    @else
        {{ $slot }}
    @endif
</div>
