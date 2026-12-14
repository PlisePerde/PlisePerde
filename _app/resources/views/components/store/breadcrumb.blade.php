@props(['items', 'schema' => false])

@php
    $trail = array_values($items);
    $count = count($trail);
    // A long trail folds its middle into one menu button: the first item, the button, then the last two (the shadcn breadcrumb ellipsis).
    $folds = $count > 4;
    $hidden = $folds ? array_slice($trail, 1, $count - 3) : [];
    $entries = [];

    foreach ($trail as $index => $item) {
        if ($folds && $index > 0 && $index < $count - 2) {
            if ($index === 1) {
                $entries[] = ['kind' => 'fold'];
            }

            continue;
        }

        $entries[] = ['kind' => $index === $count - 1 ? 'page' : 'link', 'item' => $item];
    }

    $last = count($entries) - 1;
@endphp

{{-- One trail for every page (design-system.md §8): links with a dot between them (the shadcn dot separator), the page itself last with aria-current, a long trail folded into a menu. On a phone the trail is the way up only: the page's own heading names where the visitor is, so the last item and the icon before it are read but not drawn (a trail of one item stays). --}}
<nav aria-label="{{ __('store.breadcrumb') }}" {{ $attributes }}>
    <ol class="type-caption flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1 text-text-muted" data-breadcrumb>
        @foreach ($entries as $position => $entry)
            <li @class(['flex max-w-full min-w-0 items-center', 'max-sm:sr-only' => $position === $last && $position > 0])>
                @if ($entry['kind'] === 'page')
                    <span aria-current="page" class="min-w-0 break-words text-text-strong">{{ $entry['item']['label'] }}</span>
                @elseif ($entry['kind'] === 'fold')
                    <span class="relative inline-flex" x-data="storeBreadcrumbMenu" x-on:keydown.escape="escape" x-on:click.outside="close" x-on:focusout="leave" data-breadcrumb-fold>
                        <button type="button" x-ref="toggle" x-on:click="toggle" x-on:keydown="triggerKey" aria-expanded="false" x-bind:aria-expanded="open" aria-controls="breadcrumb-fold-panel" class="tap inline-flex min-w-11 items-center justify-center hover:text-action-primary">
                            <x-store.icon name="ellipsis-horizontal" size="sm" />
                            <span class="sr-only">{{ __('layout.load_more.button') }}</span>
                        </button>
                        <div id="breadcrumb-fold-panel" x-ref="panel" x-show="open" x-cloak x-on:keydown="panelKey" x-on:click="close" class="anchored-panel absolute start-0 top-full z-(--z-dropdown) pt-2">
                            <ul role="list" class="flex max-h-80 min-w-48 flex-col overflow-y-auto overscroll-contain border border-border-subtle bg-surface py-1">
                                @foreach ($hidden as $folded)
                                    <li><x-store.link :href="$folded['url']" class="tap flex min-h-11 items-center px-card-compact wrap-anywhere text-text-body hover:bg-surface-muted hover:text-action-primary">{{ $folded['label'] }}</x-store.link></li>
                                @endforeach
                            </ul>
                        </div>
                    </span>
                @elseif (($entry['item']['menu'] ?? []) !== [])
                    {{-- An item that names a group opens the pages of the group (the shadcn dropdown item); its own page is the first row, so the way to it stays. --}}
                    <span class="relative inline-flex min-w-0" x-data="storeBreadcrumbMenu" x-on:keydown.escape="escape" x-on:click.outside="close" x-on:focusout="leave" data-breadcrumb-menu>
                        <button type="button" x-ref="toggle" x-on:click="toggle" x-on:keydown="triggerKey" aria-expanded="false" x-bind:aria-expanded="open" aria-controls="breadcrumb-menu-{{ $position }}" class="tap inline-flex min-w-11 items-center gap-1 wrap-anywhere hover:text-action-primary">
                            {{ $entry['item']['label'] }}
                            <x-store.icon name="chevron-down" size="xs" />
                        </button>
                        <div id="breadcrumb-menu-{{ $position }}" x-ref="panel" x-show="open" x-cloak x-on:keydown="panelKey" x-on:click="close" class="anchored-panel absolute start-0 top-full z-(--z-dropdown) pt-2">
                            <ul role="list" class="flex max-h-80 min-w-48 flex-col overflow-y-auto overscroll-contain border border-border-subtle bg-surface py-1">
                                <li><x-store.link :href="$entry['item']['url']" class="tap flex min-h-11 items-center px-card-compact wrap-anywhere font-medium text-text-strong hover:bg-surface-muted hover:text-action-primary">{{ $entry['item']['label'] }}</x-store.link></li>
                                @foreach ($entry['item']['menu'] as $child)
                                    @php($isCurrent = (bool) ($child['current'] ?? false))
                                    <li><x-store.link :href="$child['url']" :aria-current="$isCurrent ? 'true' : null" :class="'tap flex min-h-11 items-center px-card-compact wrap-anywhere hover:bg-surface-muted hover:text-action-primary '.($isCurrent ? 'bg-surface-muted font-medium text-text-strong' : 'text-text-body')">{{ $child['label'] }}</x-store.link></li>
                                @endforeach
                            </ul>
                        </div>
                    </span>
                @else
                    <x-store.link :href="$entry['item']['url']" class="tap inline-flex min-w-11 items-center wrap-anywhere hover:text-action-primary">{{ $entry['item']['label'] }}</x-store.link>
                @endif
            </li>
            @if ($position < $last)
                <li role="presentation" aria-hidden="true" @class(['flex items-center', 'max-sm:hidden' => $position === $last - 1])><svg aria-hidden="true" class="icon-sm shrink-0" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="3.5" /></svg></li>
            @endif
        @endforeach
    </ol>
</nav>

@if ($schema)
    <script type="application/ld+json">{!! json_encode([
        '@@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => collect($trail)->map(fn (array $item, int $index): array => array_filter([
            '@type' => 'ListItem',
            'position' => $index + 1,
            'name' => $item['label'],
            'item' => isset($item['url']) ? url($item['url']) : null,
        ]))->all(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endif
