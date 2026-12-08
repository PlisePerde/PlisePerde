@props(['name', 'label', 'value' => null, 'id' => null, 'count' => null, 'description' => null, 'muted' => false, 'align' => 'start', 'indeterminate' => false, 'selectAll' => false, 'selectChild' => false, 'error' => null, 'hint' => null, 'invalid' => false, 'hideLabel' => false])

@php
    $id ??= $name.'-'.($value ?? 'on');
    $group = $selectAll ? ['data-select-all' => '', 'x-on:change' => 'toggleAll'] : ($selectChild ? ['data-select-child' => '', 'x-on:change' => 'sync'] : []);
    $mixed = $indeterminate && ! $selectAll && ! $selectChild ? ['x-data' => 'storeIndeterminate', 'data-indeterminate' => ''] : [];
    $describedBy = trim(($hint !== null ? $id.'-hint ' : '').($error !== null ? $id.'-error' : ''));
    $state = ($describedBy !== '' ? ['aria-describedby' => $describedBy] : []) + ($invalid || $error !== null ? ['aria-invalid' => 'true'] : []);
    $wrapped = $hint !== null || $error !== null;
    // A caller that has nothing to add passes null; it must not erase the state this component sets.
    $attributes = $attributes->filter(static fn (mixed $value): bool => $value !== null);
@endphp

{{-- A checkbox (design-system.md §8.4). The box stays beside the first line of a label of any length (align is kept for older callers). description puts a second line under a bold label; muted greys a choice that cannot be taken; the trailing slot holds a value such as a price; error and hint are printed below and linked to the box; hideLabel keeps the label for assistive technology only. indeterminate shows the mixed state of a parent; selectAll and selectChild belong inside an element with x-data="storeSelectAll", which keeps the parent and its children in step. --}}
@if ($wrapped)
<div class="flex min-w-0 flex-col gap-title-desc-tight" data-choice>
@endif
<label for="{{ $id }}" @class(['tap flex min-w-0 cursor-pointer items-start gap-3 py-3 type-body has-disabled:cursor-not-allowed has-disabled:text-text-subtle', 'min-w-11 justify-center' => $hideLabel, 'text-text-strong' => ! $muted, 'text-text-subtle' => $muted])>
    <input id="{{ $id }}" name="{{ $name }}" type="checkbox" @if ($value !== null) value="{{ $value }}" @endif {{ $attributes->merge($group + $mixed + $state)->class(['size-5 shrink-0 border-border-strong text-action-primary focus:ring-focus aria-invalid:border-danger']) }}>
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
    {{ $trailing ?? '' }}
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
