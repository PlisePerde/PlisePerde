@props(['days', 'estimatedDate' => null])

<p {{ $attributes->class('type-body flex min-w-0 items-start gap-2') }} data-production-line>
    <span aria-hidden="true" class="mt-1.5 size-2 shrink-0 bg-action-primary"></span>
    <span class="min-w-0 break-words">{{ trans_choice('store.production_line', $days, ['days' => $days]) }}@if ($estimatedDate !== null) · {{ __('store.estimated_delivery', ['date' => $estimatedDate]) }}@endif</span>
</p>
