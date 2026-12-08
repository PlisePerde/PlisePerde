@props(['id', 'action', 'model', 'sent' => false, 'hint' => null])

@php
    $error = isset($errors) ? ($errors->first($model) ?: null) : null;
@endphp

{{-- "Tell me when it is back" for a sold-out product (spec 064), the one form the wizard and the simple add-to-cart share. action is the Livewire method the form calls, model the property that holds the address; the field id is the model name, so an error summary can point at it. --}}
<form id="{{ $id }}" wire:submit="{{ $action }}" {{ $attributes->class('flex min-w-0 flex-col gap-field-gap') }} novalidate data-stock-alert>
    <p class="type-body">{{ __('store.stock_alert.intro') }}</p>
    @if ($sent)
        <p role="status" class="type-body border border-border-subtle bg-surface-muted p-card-compact text-text-strong" data-stock-alert-sent>{{ __('store.stock_alert.sent') }}</p>
    @endif
    <x-store.field :name="$model" :label="__('store.stock_alert.email')" :hint="$hint" :error="$error">
        <x-store.input :name="$model" type="email" inputmode="email" autocomplete="email" autocapitalize="none" spellcheck="false" enterkeyhint="send" wire:model="{{ $model }}" :hint="$hint" :error="$error" />
    </x-store.field>
    <x-store.submit-button :id="$id.'-submit'" :target="$action" size="md">{{ __('store.stock_alert.submit') }}</x-store.submit-button>
</form>
