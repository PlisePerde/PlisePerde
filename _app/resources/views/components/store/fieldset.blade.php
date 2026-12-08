@props(['legend', 'hint' => null, 'error' => null, 'boxed' => false, 'name' => null, 'gap' => 'gap-4', 'tone' => null, 'legendHidden' => false, 'legendClass' => null])

{{-- A group of related fields under one question (design-system.md §8.4, DS-29); boxed draws the checkout-style frame around it, tone="danger" draws it in the danger colour, legendHidden keeps the legend for assistive technology only, legendClass swaps the legend role. --}}
<fieldset @if ($name !== null) id="{{ $name }}" tabindex="-1" @endif {{ $attributes->class(['flex min-w-0 flex-col '.$gap, 'border border-border p-panel' => $boxed && $tone === null, 'border border-danger p-panel' => $boxed && $tone === 'danger']) }} @if ($name !== null && ($hint !== null || $error !== null)) aria-describedby="{{ trim(($hint !== null ? $name.'-hint ' : '').($error !== null ? $name.'-error' : '')) }}" @endif>
    <legend @class(['sr-only' => $legendHidden, $legendClass => ! $legendHidden && $legendClass !== null, 'type-eyebrow max-w-full break-words px-2' => ! $legendHidden && $legendClass === null && $boxed, 'type-label max-w-full break-words text-text-strong' => ! $legendHidden && $legendClass === null && ! $boxed])>{{ $legend }}</legend>
    @if ($hint !== null)
        <p @if ($name !== null) id="{{ $name }}-hint" @endif class="type-description break-words">{{ $hint }}</p>
    @endif
    {{ $slot }}
    @if ($error !== null)
        <p @if ($name !== null) id="{{ $name }}-error" @endif role="alert" class="type-body break-words text-danger"><span class="sr-only">{{ __('store.error_prefix') }}</span> {{ $error }}</p>
    @endif
</fieldset>
