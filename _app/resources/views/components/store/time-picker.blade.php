@props(['name', 'label', 'value' => null, 'step' => 5, 'min' => null, 'max' => null, 'hint' => null, 'error' => null, 'disabled' => false, 'readonly' => false])

@php
    [$hour, $minute] = $value !== null && preg_match('/^(\d{2}):(\d{2})/', (string) $value, $parts) === 1 ? [$parts[1], $parts[2]] : ['', ''];
    $step = max(1, min(30, (int) $step));
    $minutes = array_map(static fn (int $minuteValue): string => str_pad((string) $minuteValue, 2, '0', STR_PAD_LEFT), range(0, 59, $step));
    $config = ['min' => $min, 'max' => $max];
    $locked = $disabled || $readonly;
@endphp

{{-- A 24-hour time picker (design-system.md §8.4): the shop's clock is 24-hour (config/regional.php), so it is an hour select and a minute select. Hours and minutes outside min and max are disabled; one hidden input holds HH:MM. A read-only picker shows the values locked. --}}
<x-store.fieldset :legend="$label" :name="$name" :hint="$hint" :error="$error" gap="gap-2" {{ $attributes->only('class') }} data-time-picker>
    <div class="flex min-w-0 flex-col gap-title-desc" x-data="storeTimePicker(@js($config))">
    <div class="flex flex-wrap items-end gap-2">
        <div class="flex min-w-24 flex-col gap-title-desc-tight">
            <label for="{{ $name }}-hour" class="type-caption">{{ __('fields.time.hour') }}</label>
            <x-store.select :name="$name.'-hour'" x-ref="hour" x-on:change="changed" :aria-invalid="$error !== null ? 'true' : null" :disabled="$locked" class="min-w-24">
                <option value="" @selected($hour === '')>--</option>
                @foreach (range(0, 23) as $hourValue)
                    @php($hourText = str_pad((string) $hourValue, 2, '0', STR_PAD_LEFT))
                    <option value="{{ $hourText }}" @selected($hour === $hourText)>{{ $hourText }}</option>
                @endforeach
            </x-store.select>
        </div>
        <span class="pb-3 text-text-muted" aria-hidden="true">:</span>
        <div class="flex min-w-24 flex-col gap-title-desc-tight">
            <label for="{{ $name }}-minute" class="type-caption">{{ __('fields.time.minute') }}</label>
            <x-store.select :name="$name.'-minute'" x-ref="minute" x-on:change="changed" :aria-invalid="$error !== null ? 'true' : null" :disabled="$locked" class="min-w-24">
                <option value="" @selected($minute === '')>--</option>
                @foreach ($minutes as $minuteText)
                    <option value="{{ $minuteText }}" @selected($minute === $minuteText)>{{ $minuteText }}</option>
                @endforeach
            </x-store.select>
        </div>
    </div>
    <input type="hidden" id="{{ $name }}-value" name="{{ $name }}" value="{{ $hour !== '' && $minute !== '' ? $hour.':'.$minute : '' }}" x-ref="value" @disabled($disabled) {{ $attributes->except('class') }}>
    </div>
</x-store.fieldset>
