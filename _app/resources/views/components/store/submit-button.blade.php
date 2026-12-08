@props(['id', 'variant' => 'primary', 'size' => 'lg', 'target' => null, 'hint' => false, 'busyLabel' => null, 'describedBy' => null, 'slowMessage' => null, 'disabled' => false, 'loading' => false])

@php
    $busyText = $busyLabel ?? __('shopping.submit.busy');
    $livewire = $target !== null;
    // A disabled button stays focusable and never submits; a loading one is already on its way (server state).
    $buttonAttributes = match (true) {
        $disabled && ! $loading => ['aria-disabled' => 'true'],
        $loading => [],
        $livewire => ['wire:loading.attr' => 'aria-disabled', 'wire:target' => $target],
        default => ['x-bind:aria-busy' => 'busy', 'x-bind:aria-disabled' => 'busy', 'x-on:click' => 'guard($event)'],
    };
    $described = trim(($hint ? $id.'-hint ' : '').($describedBy ?? ''));
    $buttonAttributes += $described === '' ? [] : ['aria-describedby' => $described];
    $buttonBag = new \Illuminate\View\ComponentAttributeBag($buttonAttributes);
@endphp

{{-- The one submit button for a form that must not be sent twice (checkout, payment, order). With a Livewire action (target) the button says it is busy (aria-disabled, never the disabled attribute, so a lost connection cannot lock the form for good) and shows a spinner while the request runs; on a plain form a small Alpine component locks it after the first valid submit, ignores a second click, and unlocks when the page comes back from the history. The status text is read out once. The server still protects the order with an idempotency key; the lock is only the first line. --}}
<div {{ $attributes->class('flex flex-col gap-2') }} @if ($livewire) wire:loading.attr="aria-busy" wire:target="{{ $target }}" @else x-data="submitButton" x-on:submit.window="locked($event)" x-on:pageshow.window="release" @endif data-submit-button>
    <x-store.button :type="$disabled ? 'button' : 'submit'" :variant="$variant" :size="$size" :loading="$loading" id="{{ $id }}" class="w-full sm:w-auto" :attributes="$buttonBag">
        @if ($loading)
            <span>{{ $busyText }}</span>
        @else
            @if ($disabled)
            @elseif ($livewire)
                <x-store.spinner wire:loading.inline-flex wire:target="{{ $target }}" />
            @else
                <x-store.spinner x-show="busy" x-cloak />
            @endif
            <span>{{ $slot }}</span>
        @endif
    </x-store.button>
    <span class="sr-only" role="status" aria-live="polite">
        @if ($livewire)
            <span wire:loading wire:target="{{ $target }}">{{ $busyText }}</span>
        @else
            <span x-show="busy">{{ $busyText }}</span>
        @endif
    </span>
    @if ($slowMessage !== null && $livewire)
        <p class="type-caption" role="status" wire:loading.delay.longest wire:target="{{ $target }}" data-submit-slow>{{ $slowMessage }}</p>
    @endif
    @if ($hint)
        <p id="{{ $id }}-hint" class="type-caption" data-submit-hint>{{ __('shopping.submit.hint_once') }}</p>
    @endif
</div>
