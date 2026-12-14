@props(['model' => null, 'name' => null])

{{-- The trap field of a public form (SEC-14): a Livewire form binds it with model, a plain form posts it under name. --}}
@php($binding = new \Illuminate\View\ComponentAttributeBag(array_filter(['wire:model' => $model, 'name' => $name], static fn (?string $value): bool => $value !== null)))
<div aria-hidden="true" class="absolute -left-[9999px] size-px overflow-hidden">
    <label>
        <span>{{ __('store.leave_empty') }}</span>
        <input type="text" {{ $binding }} tabindex="-1" autocomplete="off" class="tap">
    </label>
</div>
@error('formStamp')
    <p role="alert" class="text-sm text-danger">{{ $message }}</p>
@enderror
