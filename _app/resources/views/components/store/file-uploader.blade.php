@props(['name', 'label', 'accept' => [], 'maxBytes' => 5242880, 'maxFiles' => 1, 'files' => [], 'hint' => null, 'error' => null, 'required' => false, 'optional' => false, 'disabled' => false])

@php
    $multiple = $maxFiles > 1;
    $largest = \Illuminate\Support\Number::fileSize($maxBytes, 0, 1);
    $limits = __('controls.limits', ['size' => $largest, 'count' => $maxFiles]);
    $types = __('controls.accepted_types', ['types' => implode(', ', $accept)]);
    $describedBy = trim(($hint !== null ? $name.'-hint ' : '').$name.'-limits'.($error !== null ? ' '.$name.'-error' : ''));
    // The Livewire property is filled through the upload calls of the component script, not by the input itself, so a removed
    // file leaves the property too and nothing is uploaded twice.
    $model = $attributes->whereStartsWith('wire:model')->first();
    $inputAttributes = $attributes->except('class')->filter(static fn (mixed $value, string $key): bool => ! str_starts_with($key, 'wire:model'));
    $config = [
        'accept' => array_values($accept),
        'maxBytes' => $maxBytes,
        'maxFiles' => $maxFiles,
        'multiple' => $multiple,
        'disabled' => $disabled,
        'model' => is_string($model) && $model !== '' ? $model : null,
        'locale' => app()->getLocale(),
        'files' => array_map(static fn (array $file): array => ['name' => $file['name'], 'size' => $file['size'], 'progress' => $file['progress'] ?? null, 'error' => $file['error'] ?? null], $files),
        'messages' => [
            'tooLarge' => __('controls.too_large', ['name' => ':name', 'size' => $largest]),
            'wrongType' => __('controls.wrong_type', ['name' => ':name']),
            'tooMany' => __('controls.too_many', ['count' => $maxFiles]),
            'remove' => __('controls.remove_file', ['name' => ':name']),
            'progress' => __('controls.upload_progress', ['name' => ':name']),
            'failed' => __('ds2_forms.upload.failed', ['name' => ':name']),
        ],
    ];
@endphp

{{-- A drop zone over a native file input: dropping, tapping and the keyboard all end in the same input, so a plain form receives the files as it does without this component; with wire:model the script uploads and removes them through Livewire. --}}
<x-store.field :name="$name" :label="$label" :hint="$hint" :error="$error" :required="$required" :optional="$optional" {{ $attributes->only('class') }}>
    <div x-data="storeFileUploader(@js($config))" class="flex min-w-0 flex-col gap-3">
        <div
            x-on:dragover.prevent="dragOver"
            x-on:dragleave="dragLeave"
            x-on:drop.prevent="drop"
            x-bind:data-dragging="dragging"
            @class([
                'flex min-w-0 flex-col items-start gap-3 border border-dashed p-card has-[:focus-visible]:focus-ring data-[dragging=true]:bg-surface-muted',
                'border-border-strong bg-surface' => $error === null && ! $disabled,
                'border-danger bg-surface' => $error !== null,
                'border-border-subtle bg-surface-sunken text-text-muted' => $disabled,
            ])
        >
            <x-store.icon name="arrow-up-tray" size="lg" />
            <p class="type-label wrap-anywhere">{{ __('controls.drop_hint') }}</p>
            <p id="{{ $name }}-limits" class="type-caption wrap-anywhere">@if ($accept !== []){{ $types }}. @endif{{ $limits }}.</p>
            <input
                id="{{ $name }}"
                name="{{ $name }}{{ $multiple ? '[]' : '' }}"
                type="file"
                class="sr-only"
                x-ref="input"
                x-on:change="choose"
                @if ($accept !== []) accept="{{ implode(',', $accept) }}" @endif
                @if ($multiple) multiple @endif
                @required($required)
                @disabled($disabled)
                aria-describedby="{{ $describedBy }}"
                @if ($error !== null) aria-invalid="true" @endif
                {{ $inputAttributes }}
            >
            <label for="{{ $name }}" @class(['tap store-button store-button-secondary px-4 text-sm', 'cursor-pointer' => ! $disabled]) @if ($disabled) aria-disabled="true" @endif>{{ __('controls.choose_files') }}</label>
        </div>
        <p class="type-body text-danger empty:hidden" role="status" x-text="notice"></p>
        <ul x-show="hasFiles()" x-cloak class="flex min-w-0 flex-col divide-y divide-border border-y border-border" aria-label="{{ __('controls.file_list') }}">
            <template x-for="file in files" x-bind:key="file.id">
                <li class="flex min-w-0 flex-col gap-title-desc py-3">
                    <div class="flex min-w-0 flex-wrap items-center gap-x-3">
                        <span class="type-body min-w-0 flex-1 basis-24 break-all text-text-strong" x-text="file.name"></span>
                        <span class="type-data max-w-full wrap-anywhere" x-text="file.size"></span>
                        <x-store.icon-button icon="x-mark" label="{{ __('store.close') }}" x-bind:aria-label="file.removeLabel" x-on:click="remove(file.id)" :disabled="$disabled" data-file-remove />
                    </div>
                    <progress class="store-progress" max="100" x-show="isUploading(file)" x-bind:value="file.progress" x-bind:aria-label="file.progressLabel"></progress>
                    <p class="type-caption text-success" x-show="isDone(file)">{{ __('controls.uploaded') }}</p>
                    <p class="type-body text-danger" role="alert" x-show="file.error" x-text="file.error"></p>
                </li>
            </template>
        </ul>
    </div>
</x-store.field>
