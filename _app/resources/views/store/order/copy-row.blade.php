{{-- One line of the transfer card: "Label: value" reads as one phrase and wraps as text; when the value is typed into a banking app, a copy button closes the line and copies the bare value. --}}
<div class="flex min-w-0 flex-wrap items-center justify-between gap-x-action gap-y-2 py-action" role="listitem" data-transfer-{{ $marker }} @if ($copy !== null) x-data="copyText(@js($copy))" @endif>
    <p class="min-w-0 flex-1 basis-56 break-words">
        <span class="type-body text-text-muted">{{ $label }}:</span>
        <span @class(['type-price tabular-nums text-text-strong' => $strong, 'type-body text-text-strong' => ! $strong])>@if ($ltr)<bdi dir="ltr" class="wrap-anywhere">{{ $value }}</bdi>@else{{ $value }}@endif</span>
    </p>
    @if ($copy !== null)
        <x-store.button variant="secondary" size="sm" class="shrink-0 gap-1.5" x-on:click="copy()">
            <x-store.icon name="document-duplicate" size="sm" x-show="! copied" />
            <x-store.icon name="check" size="sm" x-show="copied" x-cloak />
            <span x-text="copied ? {{ \Illuminate\Support\Js::from(__('order_page.transfer.copied')) }} : {{ \Illuminate\Support\Js::from(__('order_page.transfer.copy')) }}">{{ __('order_page.transfer.copy') }}</span><span class="sr-only">: {{ $label }}</span>
        </x-store.button>
    @endif
</div>
