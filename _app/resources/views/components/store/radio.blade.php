@props(['name', 'label', 'value' => null, 'count' => null, 'id' => null, 'description' => null, 'error' => null, 'hint' => null, 'invalid' => false, 'hideLabel' => false])

@php
    $id ??= $name.'-'.($value ?? 'on');
    $describedBy = trim(($hint !== null ? $id.'-hint ' : '').($error !== null ? $id.'-error' : ''));
    $state = ($describedBy !== '' ? ['aria-describedby' => $describedBy] : []) + ($invalid || $error !== null ? ['aria-invalid' => 'true'] : []);
    $wrapped = $hint !== null || $error !== null;
    $attributes = $attributes->filter(static fn (mixed $value): bool => $value !== null);
@endphp

{{-- A radio choice (design-system.md §8.4), the twin of x-store.checkbox: description adds a second line, error and hint are linked to the control, hideLabel keeps the label for assistive technology only. --}}
@if ($wrapped)
<div class="flex min-w-0 flex-col gap-title-desc-tight" data-choice>
@endif
<label for="{{ $id }}" @class(['tap flex min-w-0 cursor-pointer items-start gap-3 py-3 type-body text-text-strong has-disabled:cursor-not-allowed has-disabled:text-text-subtle', 'min-w-11 justify-center' => $hideLabel])>
    <input id="{{ $id }}" name="{{ $name }}" type="radio" @if ($value !== null) value="{{ $value }}" @endif {{ $attributes->merge($state)->class(['size-5 shrink-0 border-border-strong text-action-primary focus:ring-focus aria-invalid:border-danger']) }}>
    @if ($hideLabel)
        <span class="sr-only">{{ $label }}</span>
    @elseif ($description !== null)
        <span class="min-w-0 flex-1 break-words"><span class="type-card-title block">{{ $label }}</span><span class="type-description block">{{ $description }}</span></span>
    @else
        <span class="min-w-0 flex-1 break-words">{{ $label }}</span>
    @endif
    @if ($count !== null)
        <span class="type-data">{{ $count }}</span>
    @endif
</label>
@if ($wrapped)
    @if ($hint !== null)
        <p id="{{ $id }}-hint" class="type-caption">{{ $hint }}</p>
    @endif
    @if ($error !== null)
        <p id="{{ $id }}-error" role="alert" class="type-body text-danger"><span class="sr-only">{{ __('store.error_prefix') }}</span> {{ $error }}</p>
    @endif
</div>
@endif
