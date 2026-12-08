@props(['name', 'label', 'options', 'selected' => null, 'disabled' => false, 'error' => null, 'hint' => null])

@php
    $selected ??= array_key_first($options);
    $describedBy = trim(($hint !== null ? $name.'-hint ' : '').($error !== null ? $name.'-error' : ''));
@endphp

{{-- A segmented control that switches one view or value (APG radio group): native radios share one name, so the arrow keys move and select, Tab enters the group once, and wire:model works. The segments wrap onto a new line when the box is narrow. --}}
<x-store.fieldset :legend="$label" :name="$name" :hint="$hint" :error="$error" gap="gap-label" {{ $attributes->only('class') }}>
    <div role="radiogroup" aria-label="{{ $label }}" @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif @if ($error !== null) aria-invalid="true" @endif class="flex max-w-full flex-wrap ps-px pt-px">
        @foreach ($options as $value => $optionLabel)
            <label @class(['relative -ms-px -mt-px flex min-w-0 grow-0 has-disabled:cursor-not-allowed', 'cursor-pointer' => ! $disabled])>
                <input type="radio" name="{{ $name }}" value="{{ $value }}" class="peer sr-only" @checked((string) $value === (string) $selected) @disabled($disabled) {{ $attributes->except('class') }}>
                <span @class(['tap type-label inline-flex min-w-11 items-center justify-center border px-4 py-2 text-center wrap-anywhere text-text-strong hover:bg-surface-muted peer-checked:bg-surface-inverse peer-checked:text-text-inverse peer-focus-visible:focus-ring-inset peer-disabled:bg-surface-sunken peer-disabled:text-text-muted peer-disabled:hover:bg-surface-sunken', 'border-border-strong' => $error === null, 'border-danger' => $error !== null])>{{ $optionLabel }}</span>
            </label>
        @endforeach
    </div>
</x-store.fieldset>
