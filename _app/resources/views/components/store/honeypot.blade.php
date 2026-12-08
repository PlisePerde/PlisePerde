@props(['model'])

<div aria-hidden="true" class="absolute -left-[9999px] size-px overflow-hidden">
    <label>
        <span>{{ __('store.leave_empty') }}</span>
        <input type="text" wire:model="{{ $model }}" tabindex="-1" autocomplete="off" class="tap">
    </label>
</div>
@error('formStamp')
    <p role="alert" class="text-sm text-danger">{{ $message }}</p>
@enderror
