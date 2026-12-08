@props(['items', 'schema' => false])

{{-- On a phone the trail is the way up only: the page's own heading names where the visitor is, so the last item and its separator are read but not drawn (a trail of one item stays). --}}
<nav aria-label="{{ __('store.breadcrumb') }}" {{ $attributes }}>
    <ol class="type-caption flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1 text-text-muted" data-breadcrumb>
        @foreach ($items as $item)
            <li @class(['flex max-w-full min-w-0 items-center gap-2', 'max-sm:sr-only' => $loop->last && ! $loop->first])>
                @if ($loop->last)
                    <span aria-current="page" class="min-w-0 break-words text-text-strong">{{ $item['label'] }}</span>
                @else
                    <x-store.link :href="$item['url']" class="tap inline-flex min-w-11 items-center wrap-anywhere hover:text-action-primary">{{ $item['label'] }}</x-store.link>
                    <span aria-hidden="true" @class(['max-sm:hidden' => $loop->remaining === 1])>/</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>

@if ($schema)
    <script type="application/ld+json">{!! json_encode([
        '@@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => collect($items)->values()->map(fn (array $item, int $index): array => array_filter([
            '@type' => 'ListItem',
            'position' => $index + 1,
            'name' => $item['label'],
            'item' => isset($item['url']) ? url($item['url']) : null,
        ]))->all(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endif
