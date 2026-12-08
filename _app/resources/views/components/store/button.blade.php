@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'type' => 'button', 'loading' => false, 'disabled' => false])

@php
    $variants = ['primary', 'secondary', 'dark', 'ghost', 'ghost-inverse', 'danger'];
    $sizes = [
        'sm' => 'store-button-sm text-sm',
        'md' => 'store-button-md text-sm',
        'lg' => 'store-button-lg min-h-control-lg text-sm',
    ];
    // The look of every variant lives once in store/buttons.css, so a page with many buttons does not repeat it (CRW-14).
    // The link variant is an action that reads as text: no box, no padding and no size.
    $classes = $variant === 'link'
        ? 'tap store-button-link'
        : 'tap store-button store-button-'.(in_array($variant, $variants, true) ? $variant : 'primary').' '.($sizes[$size] ?? $sizes['md']);
    $blocked = $disabled || $loading;
    // A loading button takes no second click.
    if ($loading) {
        $attributes = $attributes->filter(static fn (mixed $value, string $key): bool => ! str_starts_with($key, 'wire:click'))->merge(['aria-busy' => 'true']);
    }
    // A button that fires a Livewire action says it is busy while that action runs (STF-01-0044).
    $action = $href === null ? $attributes->get('wire:click') : null;
    $busy = $action !== null && ! $attributes->has('wire:loading.attr') ? ['wire:loading.attr' => 'aria-busy', 'wire:target' => $action] : [];
@endphp

{{-- loading shows a spinner, sets aria-busy and blocks the control; a blocked link keeps no address. --}}
@if ($href !== null && $blocked)
    <span role="link" aria-disabled="true" {{ $attributes->class($classes) }}>@if ($loading)<x-store.spinner size="size-4" />@endif{{ $slot }}</span>
@elseif ($href !== null)
    <x-store.link :href="$href" {{ $attributes->class($classes) }}>{{ $slot }}</x-store.link>
@else
    <button type="{{ $type }}" {{ $attributes->merge($busy)->class($classes) }} @disabled($blocked)>@if ($loading)<x-store.spinner size="size-4" />@endif{{ $slot }}</button>
@endif
