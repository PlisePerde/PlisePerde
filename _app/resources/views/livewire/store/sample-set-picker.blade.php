<div class="flex min-w-0 flex-col gap-stack" id="sample-set" data-sample-set-picker>
    @if (! $isOpen || $fabrics === [])
        <p class="type-body" data-sample-set-empty>{{ __('samples.empty') }}</p>
    @else
        <div class="flex min-w-0 flex-wrap items-baseline justify-between gap-x-stack gap-y-title-desc">
            <p id="sample-set-label" class="type-label text-text-strong">{{ __('samples.picker_label') }}</p>
            <p class="type-caption text-text-muted tabular-nums" role="status" data-sample-set-status>
                @if ($left === null)
                    {{ trans_choice('samples.chosen_open', $pickedCount, ['count' => $pickedCount]) }}
                @elseif ($left === 0 && $pickedCount === 0)
                    {{ __('samples.limit_reached') }}
                @else
                    {{ __('samples.picker_status', ['chosen' => $pickedCount, 'left' => $left]) }}
                @endif
            </p>
        </div>
        {{-- The wizard's own fabric card (x-store.option-card). Up to six columns from sm, never more than the set has fabrics, so a
             short set fills its one row; a phone keeps three (a four-fabric set four) so a card stays a comfortable tap; below three a
             card keeps the three-column size. --}}
        @php($grid = match (true) { count($fabrics) <= 3 => 'grid-cols-3', count($fabrics) === 4 => 'grid-cols-4', count($fabrics) === 5 => 'grid-cols-3 sm:grid-cols-5', default => 'grid-cols-3 sm:grid-cols-6' })
        <ul role="list" class="grid auto-rows-fr gap-2 {{ $grid }}" aria-labelledby="sample-set-label">
            @foreach ($fabrics as $fabric)
                <li class="min-w-0" wire:key="set-fabric-{{ $fabric['key'] }}" data-sample-set-fabric="{{ $fabric['key'] }}" data-state="{{ $fabric['inCart'] ? 'in-cart' : ($fabric['picked'] ? 'picked' : ($fabric['blocked'] ? 'blocked' : 'idle')) }}">
                    <x-store.option-card :name="$fabric['name']" :image="$fabric['image']" :colour="$fabric['colour']" :reserve-image="true"
                        :effect="$fabric['inCart'] ? __('samples.in_cart') : null" :selected="$fabric['picked'] || $fabric['inCart']" :disabled="$fabric['inCart'] || $fabric['blocked']"
                        :title="$fabric['blocked'] ? __('samples.limit_reached') : null" wire:click="toggle({{ \Illuminate\Support\Js::from($fabric['key']) }})" />
                </li>
            @endforeach
        </ul>
        <x-store.button variant="primary" size="lg" class="w-full sm:w-auto sm:self-start" wire:click="addToCart" wire:loading.attr="aria-busy" wire:target="addToCart"
            :aria-disabled="$pickedCount === 0 ? 'true' : null" :aria-describedby="$pickedCount === 0 ? 'sample-set-hint' : null" data-sample-set-add>{{ __('store.cart.add') }}</x-store.button>
        @if ($pickedCount === 0)
            <p id="sample-set-hint" class="type-caption text-text-muted">{{ __('samples.picker_none') }}</p>
        @endif
    @endif
</div>
