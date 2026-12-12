@props(['items' => null, 'layout' => 'row'])

@php
    // The four reassurances of the shop unless the caller passes its own list ([icon, label, text]).
    $items ??= array_map(static fn (array $item): array => ['icon' => $item[0], 'label' => __('commerce.trust.'.$item[1].'_label'), 'text' => __('commerce.trust.'.$item[1].'_text')], [
        ['lock-closed', 'secure_payment'],
        ['shield-check', 'warranty'],
        ['arrow-uturn-left', 'returns'],
        ['scissors', 'made_to_measure'],
    ]);
@endphp

{{-- Short reassurance items (payment, warranty, returns, made to measure): an icon, a label and one sentence each, in a row or a grid. A lone last item takes the whole row, so no empty cell shows. --}}
@if ($items !== [])
    <ul {{ $attributes->class(['card-grid grid sm:grid-cols-2 sm:[&>li:last-child:nth-child(odd)]:col-span-2', 'lg:auto-cols-fr lg:grid-flow-col lg:grid-cols-none lg:[&>li:last-child:nth-child(odd)]:col-span-1' => $layout === 'row' && count($items) <= 4, 'lg:grid-cols-4 lg:[&>li:last-child:nth-child(odd)]:col-span-1' => $layout === 'row' && count($items) > 4]) }} aria-label="{{ __('commerce.trust.label') }}" data-trust-badges>
        @foreach ($items as $item)
            <li class="card-tile flex min-w-0 items-stretch gap-action p-card">
                <span class="flex shrink-0 items-center justify-center self-stretch" aria-hidden="true"><x-store.icon :name="$item['icon']" size="xl" class="text-text-strong" /></span>
                <div class="flex min-w-0 flex-col gap-title-desc-tight">
                    <p class="type-card-title break-words">{{ $item['label'] }}</p>
                    @if (($item['text'] ?? null) !== null)
                        <p class="type-body break-words">{{ $item['text'] }}</p>
                    @endif
                </div>
            </li>
        @endforeach
    </ul>
@endif
