@props(['item'])

{{-- The wide panel of one header item (N-01): its links as picture tiles, the item's own picture as the promotion and the way to everything. --}}
<div {{ $attributes->class('absolute top-full inset-x-0 z-(--z-shell) hidden border-b border-border bg-surface group-focus-within:block group-hover:block') }} x-bind:class="{ 'block!': open }" data-mega-panel>
    <div class="container-page flex flex-wrap items-start gap-10 py-8">
        <ul role="list" class="grid min-w-0 grow basis-96 grid-cols-2 gap-x-6 gap-y-4 md:grid-cols-3 xl:grid-cols-4">
            @foreach ($item['children'] as $child)
                <li>
                    <x-store.link :href="$child['url']" :target="($child['new_tab'] ?? false) ? '_blank' : null" :rel="($child['external'] ?? false) ? 'noopener' : null" class="tap group/tile flex flex-col gap-2 text-sm font-medium">
                        @if (($child['picture'] ?? null) !== null)
                            <img src="{{ $child['picture']->thumb }}" srcset="{{ $child['picture']->srcset }}" sizes="12rem" alt="{{ $child['picture']->alt }}" @if (filled($child['picture']->alt)) title="{{ $child['picture']->alt }}" @endif aria-hidden="true" width="{{ $child['picture']->width }}" height="{{ $child['picture']->height }}" loading="lazy" decoding="async" class="aspect-4/3 w-full border border-border object-cover">
                        @endif
                        <span class="group-hover/tile:text-action-primary">{{ $child['label'] }}</span>
                    </x-store.link>
                </li>
            @endforeach
        </ul>
        <div class="flex w-full min-w-0 shrink-0 flex-col gap-3 md:w-72">
            @if (($item['picture'] ?? null) !== null)
                <x-store.link :href="$item['url']" class="tap block"><img src="{{ $item['picture']->url }}" srcset="{{ $item['picture']->srcset }}" sizes="18rem" alt="{{ $item['label'] }}" @if (filled($item['label'])) title="{{ $item['label'] }}" @endif width="{{ $item['picture']->width }}" height="{{ $item['picture']->height }}" loading="lazy" decoding="async" class="aspect-4/3 w-full border border-border object-cover"></x-store.link>
            @endif
            <x-store.link :href="$item['url']" class="tap inline-flex items-center gap-2 text-sm underline">{{ __('store.see_all', ['name' => $item['label']]) }}<x-store.icon name="arrow-right" size="sm" /></x-store.link>
        </div>
    </div>
</div>
