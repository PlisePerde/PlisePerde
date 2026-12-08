@php
    $groups = ['Storefront pages' => $pages->storefront(), ...$pages->content(), 'Error pages' => $pages->errors(), ...$pages->panels()];
@endphp

<div class="specimen-groups" data-styleguide-pages>
    <p class="max-w-prose text-gray-700">Every address opens in a new tab. Pages that need an order or a token (order thanks, card payment, review form, stock alerts) cannot be opened without that record.</p>

    @foreach ($groups as $title => $links)
        @continue ($links === [])
        <div class="flex flex-col gap-3">
            <h3 class="heading-card">{{ $title }} ({{ count($links) }})</h3>
            <ul class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($links as $link)
                    <li class="min-w-0 border border-gray-200"><x-store.link :href="$link['url']" target="_blank" rel="noopener" class="tap flex items-center justify-between gap-3 px-3 hover:bg-gray-50"><span class="min-w-0 break-words">{{ $link['label'] }}</span><x-store.icon name="arrow-top-right-on-square" size="size-4 text-gray-500" /></x-store.link></li>
                @endforeach
            </ul>
        </div>
    @endforeach
</div>
