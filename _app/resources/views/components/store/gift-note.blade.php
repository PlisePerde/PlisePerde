@props(['name' => 'gift_note', 'max' => 200, 'enabled' => false, 'value' => '', 'error' => null, 'id' => null])

@php
    $id ??= $name;
    $value = (string) $value;
    $counter = __('commerce.gift_note.counter');
    $describedBy = trim($id.'-hint '.$id.'-count'.($error !== null ? ' '.$id.'-error' : ''));
@endphp

{{-- An optional gift message: without JavaScript the box is simply there; with it, the checkbox reveals the box and a counter keeps the limit in view, said aloud only close to the limit. id keeps two notes on one page apart. --}}
<div {{ $attributes->class('flex min-w-0 flex-col gap-action') }} x-data="storeGiftNote(@js($enabled), @js($value), @js($max), @js($counter))" data-gift-note>
    <x-store.checkbox :name="$name.'_enabled'" :id="$id.'-toggle'" :label="__('commerce.gift_note.toggle')" x-model="enabled" :aria-controls="$id.'-field'" :checked="$enabled" />
    <div id="{{ $id }}-field" x-show="enabled" class="min-w-0">
        <x-store.field :name="$id" :label="__('commerce.gift_note.label')" :hint="__('commerce.gift_note.hint')" :error="$error">
            <x-store.textarea :name="$id" rows="3" :maxlength="$max" x-model="text" :aria-describedby="$describedBy" :error="$error" class="w-full">{{ $value }}</x-store.textarea>
            <p id="{{ $id }}-count" class="type-data self-end" x-text="counter">{{ str_replace([':count', ':max'], [mb_strlen($value), $max], $counter) }}</p>
            <p class="sr-only" role="status" x-text="remaining > 20 ? '' : counter"></p>
        </x-store.field>
    </div>
</div>
