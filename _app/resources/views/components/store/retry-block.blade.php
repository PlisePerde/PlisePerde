@props(['message' => null, 'retryAction' => null, 'retryLabel' => null, 'retrying' => false, 'reportUrl' => null, 'retryAttributes' => []])

@php
    $message ??= __('states.retry_block.message');
    $retryText = $retrying ? __('states.retrying') : ($retryLabel ?? __('states.retry'));
    $actionAttributes = $retrying ? [] : ($retryAction !== null ? ['wire:click' => $retryAction] : []) + $retryAttributes;
    $attributesRetry = new \Illuminate\View\ComponentAttributeBag($actionAttributes);
@endphp

{{-- The failure of one part of a page (design-system.md §8.5): what could not load, a button that tries again and a link to report it. The rest of the page stays usable, so it is a single alert and not a whole page state. --}}
<div role="alert" @if ($retrying) aria-busy="true" @endif {{ $attributes->class('flex flex-wrap items-center gap-3 border border-danger bg-surface p-4 text-sm') }} data-retry-block>
    <p class="flex min-w-0 flex-1 basis-48 items-start gap-2 text-danger">
        <x-store.icon name="exclamation-circle" size="sm" class="mt-0.5" />
        <span class="min-w-0 wrap-anywhere">{{ $message }}</span>
    </p>
    <div class="flex flex-wrap items-center gap-3">
        <x-store.button variant="secondary" size="sm" :aria-disabled="$retrying ? 'true' : null" {{ $attributesRetry }} data-retry>
            @if ($retrying)
                <x-store.spinner />
            @else
                <x-store.icon name="arrow-path" size="sm" />
            @endif
            <span>{{ $retryText }}</span>
        </x-store.button>
        @if ($reportUrl !== null)
            <x-store.link :href="$reportUrl" class="tap inline-flex items-center text-text-strong underline underline-offset-2" data-report>{{ __('states.report') }}</x-store.link>
        @endif
    </div>
</div>
