@props(['facet', 'values'])

{{-- The values of one filter as toggles, with what each would show. A blocked value stays focusable and has no click expression. --}}
<ul role="list" class="flex min-w-0 flex-wrap gap-action">
    @foreach ($values as $value)
        <li class="min-w-0 max-w-full" wire:key="facet-{{ $facet }}-{{ $value['value'] }}-{{ $loop->index }}">
            @if ($value['hex'] !== null && $facet === 'color')
                <x-store.swatch :label="$value['label'].' ('.$value['count'].')'" :color="$value['hex']" :selected="$value['selected']" :disabled="$value['disabled']" wire:click="toggle({{ \Illuminate\Support\Js::from($facet) }}, {{ \Illuminate\Support\Js::from($value['value']) }})" />
            @elseif ($value['disabled'])
                <x-store.chip aria-disabled="true" class="line-through">{{ $value['label'] }} <span>({{ $value['count'] }})</span></x-store.chip>
            @else
                <x-store.chip :selected="$value['selected']" wire:click="toggle({{ \Illuminate\Support\Js::from($facet) }}, {{ \Illuminate\Support\Js::from($value['value']) }})">{{ $value['label'] }} <span>({{ $value['count'] }})</span></x-store.chip>
            @endif
        </li>
    @endforeach
</ul>
