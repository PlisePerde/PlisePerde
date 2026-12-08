<x-filament-widgets::widget>
    <x-filament::section :heading="__('order_ops.catalog.readiness')" collapsible>
        @if ($reasons === [])
            <p>{{ __('order_ops.catalog.ready') }}</p>
        @elseif ($reasons !== null)
            <ul class="list-disc ps-5">
                @foreach ($reasons as $reason)
                    <li>{{ $reason }}</li>
                @endforeach
            </ul>
        @endif
        @if ($advice !== [])
            <ul class="list-disc ps-5" data-claim-advice>
                @foreach ($advice as $line)
                    <li>{{ $line }}</li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
