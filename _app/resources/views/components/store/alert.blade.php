@props(['variant' => 'info'])

@php
    $variants = [
        'info' => ['classes' => 'border-(color:--alert-info-border) bg-(color:--alert-info-bg) text-(color:--alert-info-fg)', 'iconClasses' => 'text-(color:--alert-info-icon)', 'icon' => 'information-circle', 'role' => 'status'],
        'success' => ['classes' => 'border-(color:--alert-success-border) bg-(color:--alert-success-bg) text-(color:--alert-success-fg)', 'iconClasses' => 'text-(color:--alert-success-icon)', 'icon' => 'check-circle', 'role' => 'status'],
        'warning' => ['classes' => 'border-(color:--alert-warning-border) bg-(color:--alert-warning-bg) text-(color:--alert-warning-fg)', 'iconClasses' => 'text-(color:--alert-warning-icon)', 'icon' => 'exclamation-triangle', 'role' => 'status'],
        'danger' => ['classes' => 'border-(color:--alert-danger-border) bg-(color:--alert-danger-bg) text-(color:--alert-danger-fg)', 'iconClasses' => 'text-(color:--alert-danger-icon)', 'icon' => 'exclamation-circle', 'role' => 'alert'],
    ];
    $chosen = $variants[$variant] ?? $variants['info'];
@endphp

{{-- The one in-page message box (design-system.md §8.5): an icon and the text; a failure is announced at once, the rest politely. --}}
<div role="{{ $chosen['role'] }}" {{ $attributes->class(['flex min-w-0 items-start gap-title-desc break-words border p-action text-sm', $chosen['classes']]) }} data-alert="{{ $variant }}">
    <x-store.icon :name="$chosen['icon']" :size="'mt-0.5 size-4 '.$chosen['iconClasses']" />
    <div class="min-w-0 flex-1">{{ $slot }}</div>
</div>
