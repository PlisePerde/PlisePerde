<x-filament-panels::page>
    {{-- Shown only while the browser has no connection; nothing is sent until it returns (AK-07). --}}
    <div wire:offline>
        <x-filament::callout color="danger" icon="heroicon-o-signal-slash" :heading="__('order_ops.offline.heading')" :description="__('order_ops.offline.body')" />
    </div>

    <div wire:offline.class="pointer-events-none opacity-50">
        {{ $this->table }}
    </div>
</x-filament-panels::page>
