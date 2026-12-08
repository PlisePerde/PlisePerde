@foreach (array_values($nodes) as $position => $node)
    @php
        $children = $level < 3 ? ($node['children'] ?? []) : [];
        $collapsed = ($node['collapsed'] ?? false) && $children !== [] && ! in_array($node['id'] ?? null, $ancestors, true);
    @endphp
    <li role="treeitem" tabindex="{{ ($node['id'] ?? null) === $focus ? '0' : '-1' }}" aria-level="{{ $level }}" aria-setsize="{{ count($nodes) }}" aria-posinset="{{ $position + 1 }}" aria-selected="{{ ($node['id'] ?? null) === $selected ? 'true' : 'false' }}" @if ($children !== []) aria-expanded="true" @endif @if ($collapsed) data-collapsed @endif @if ($node['disabled'] ?? false) aria-disabled="true" @endif class="block outline-none">
        <div @class(['tree-row type-body flex min-h-11 min-w-0 items-center gap-title-desc py-title-desc-tight pe-title-desc hover:bg-surface-muted', 'ps-2' => $level === 1, 'ps-8' => $level === 2, 'ps-14' => $level >= 3])>
            @if ($children !== [])
                <span data-toggle class="inline-flex size-4 shrink-0 items-center justify-center"><x-store.icon name="chevron-right" size="sm" class="tree-chevron" /></span>
            @else
                <span class="size-4 shrink-0"></span>
            @endif
            @isset($node['href'])
                <x-store.link :href="$node['href']" tabindex="-1" class="flex min-w-0 flex-1 items-center self-stretch break-words">{{ $node['label'] }}</x-store.link>
            @else
                <span class="min-w-0 flex-1 break-words">{{ $node['label'] }}</span>
            @endisset
        </div>
        @if ($children !== [])
            <ul role="group">
                @include('partials.tree-branch', ['nodes' => $children, 'level' => $level + 1, 'selected' => $selected, 'focus' => $focus, 'ancestors' => $ancestors])
            </ul>
        @endif
    </li>
@endforeach
