@props(['messages' => null, 'targets' => []])

@php
    // Without messages it reads the failed fields of the page's validation errors, one message each.
    $items = $messages ?? array_map(fn (array $field): string => $field[0], $errors->messages());
    // A field links to the element named in targets, else to its own name without the list index; a numbered message has no field.
    $root = static fn (string $field): string => explode('.', $field, 2)[0];
    $target = static fn (int|string $field): ?string => $targets[$field] ?? (is_int($field) ? null : $targets[$root($field)] ?? $root($field));
@endphp

{{-- The form's error summary (design-system.md §8.4): above the fields, one link per failed field, the first failed field takes the focus (form-errors.js). --}}
@if ($items !== [])
    <x-store.alert variant="danger" data-error-summary>
        <p class="type-label break-words">{{ __('store.error_summary.title') }}</p>
        <ul role="list" class="flex flex-col">
            @foreach ($items as $field => $message)
                @if (($anchor = $target($field)) !== null)
                    <li class="min-w-0"><a href="#{{ $anchor }}" class="tap inline-flex max-w-full items-center wrap-anywhere underline">{{ $message }}</a></li>
                @else
                    <li class="min-w-0 wrap-anywhere py-1">{{ $message }}</li>
                @endif
            @endforeach
        </ul>
    </x-store.alert>
@endif
