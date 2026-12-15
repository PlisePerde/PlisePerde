<span class="inline-flex size-7 shrink-0 items-center justify-center border {{ $state['box'] }}" aria-hidden="true">
    @if ($state['icon'] !== null)
        <x-store.icon :name="$state['icon']" size="sm" />
    @else
        <span class="type-caption tabular-nums text-current">{{ $number }}</span>
    @endif
</span>
