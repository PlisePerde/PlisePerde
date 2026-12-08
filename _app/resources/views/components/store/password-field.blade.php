@props(['name', 'label', 'mode' => 'new', 'meter' => false, 'minLength' => 8, 'hint' => null, 'error' => null, 'required' => false, 'optional' => false, 'disabled' => false, 'readonly' => false, 'value' => null])

@php
    $describedBy = trim(($hint !== null ? $name.'-hint ' : '').($error !== null ? $name.'-error ' : '').$name.'-caps'.($meter ? ' '.$name.'-strength' : ''));
    $config = [
        'minLength' => $minLength,
        'meter' => $meter,
        'levels' => [__('fields.password.levels.empty'), __('fields.password.levels.1'), __('fields.password.levels.2'), __('fields.password.levels.3'), __('fields.password.levels.4')],
        'messages' => ['shown' => __('fields.password.shown'), 'hidden' => __('fields.password.hidden'), 'strength' => __('fields.password.strength_announce', ['level' => ':level'])],
    ];
@endphp

{{-- A password field (design-system.md §8.4): the eye button is a toggle (aria-pressed, same name in both states) and announces the change, the optional meter is a native progress element scored from length and character variety only, a Caps Lock hint is a polite status. --}}
<x-store.field :name="$name" :label="$label" :hint="$hint" :error="$error" :required="$required" :optional="$optional" {{ $attributes->only('class') }}>
    <div class="flex min-w-0 flex-col gap-2" x-data="storePasswordField(@js($config))">
        <div class="relative">
            <input
                id="{{ $name }}"
                name="{{ $name }}"
                type="password"
                x-bind:type="inputType"
                x-ref="input"
                x-on:input="typed"
                x-on:keydown="keys"
                x-on:keyup="keys"
                x-on:blur="leave"
                autocomplete="{{ $mode === 'current' ? 'current-password' : 'new-password' }}"
                autocapitalize="none"
                spellcheck="false"
                minlength="{{ $minLength }}"
                aria-describedby="{{ $describedBy }}"
                @if ($value !== null) value="{{ $value }}" @endif
                @if ($error !== null) aria-invalid="true" @endif
                @required($required)
                @disabled($disabled)
                @readonly($readonly)
                {{ $attributes->except('class')->class('tap control pe-12') }}
            >
            <button type="button" aria-pressed="false" x-bind:aria-pressed="visible" aria-controls="{{ $name }}" aria-label="{{ __('fields.password.show') }}" x-on:click="toggle" @disabled($disabled) class="tap absolute inset-y-0 end-0 inline-flex w-11 items-center justify-center text-text-muted hover:text-text-strong disabled:cursor-not-allowed disabled:text-text-subtle">
                <span class="inline-flex" x-show="notVisible"><x-store.icon name="eye" size="md" /></span>
                <span class="inline-flex" x-show="visible" x-cloak><x-store.icon name="eye-slash" size="md" /></span>
            </button>
        </div>
        <p id="{{ $name }}-caps" role="status" class="contents"><span class="type-body text-warning" x-show="capsLock" x-cloak>{{ __('fields.password.caps_lock') }}</span></p>
        @if ($meter)
            <div id="{{ $name }}-strength" class="flex flex-col gap-1">
                <div class="flex items-baseline justify-between gap-4 text-sm">
                    <span id="{{ $name }}-strength-label" class="font-medium">{{ __('fields.password.strength') }}</span>
                    <span class="type-caption" data-password-level x-text="level">{{ __('fields.password.levels.empty') }}</span>
                </div>
                <progress class="progress-bar" max="4" value="0" data-level="0" x-bind:value="score" x-bind:data-level="score" x-bind:aria-valuetext="level" aria-labelledby="{{ $name }}-strength-label" aria-valuetext="{{ __('fields.password.levels.empty') }}"></progress>
            </div>
        @endif
        <p class="sr-only" role="status" aria-live="polite" x-text="announcement"></p>
    </div>
</x-store.field>
