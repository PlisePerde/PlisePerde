@props(['label', 'name', 'hint' => null, 'error' => null, 'required' => false, 'hideLabel' => false, 'optional' => false, 'for' => null, 'hideHint' => false])

<div {{ $attributes->class('flex min-w-0 flex-col gap-label') }}>
    <label for="{{ $for ?? $name }}" @class(['type-label break-words text-text-strong', 'sr-only' => $hideLabel])>
        {{ $label }}
        @if ($optional)
            <span class="font-normal text-text-muted" data-optional>{{ __('store.optional') }}</span>
        @endif
        @if ($required)
            <span class="text-danger" aria-hidden="true">*</span>
        @endif
    </label>
    {{ $slot }}
    @if ($hint !== null)
        <p id="{{ $name }}-hint" @class(['type-caption break-words', 'sr-only' => $hideHint])>{{ $hint }}</p>
    @endif
    @if ($error !== null)
        <p id="{{ $name }}-error" role="alert" class="type-body break-words text-danger"><span class="sr-only">{{ __('store.error_prefix') }}</span> {{ $error }}</p>
    @endif
</div>
