@props(['notice'])

@php
    $dots = ['low' => 'bg-success', 'busy' => 'bg-warning', 'overloaded' => 'bg-danger'];
@endphp

{{-- When an order placed now is handed to the carrier, and how busy the workshop is that day: a green, orange or red dot. --}}
<div {{ $attributes->class('flex min-w-0 items-start gap-action border border-border p-card') }} data-dispatch-notice="{{ $notice['state'] }}">
    <span aria-hidden="true" class="mt-1.5 size-3 shrink-0 rounded-full {{ $dots[$notice['state']] }}"></span>
    <div class="flex min-w-0 flex-col gap-title-desc-tight">
        <p class="type-card-title break-words">{{ __('product_page.dispatch.text', ['date' => $notice['date']]) }}</p>
        <p class="type-caption break-words">
            {{ __('product_page.dispatch.load', ['state' => __('product_page.dispatch.states.'.$notice['state'])]) }}
        </p>
    </div>
</div>
