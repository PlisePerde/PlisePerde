@props(['items', 'label', 'selected' => null])

@php
    // The branches above the selected item are open, whatever they say about themselves, so the item in the tab order is on screen.
    $ancestors = [];
    $find = static function (array $nodes, array $path) use (&$find, &$ancestors, $selected): void {
        foreach ($nodes as $node) {
            if ($selected !== null && ($node['id'] ?? null) === $selected) {
                $ancestors = $path;
            }

            $find($node['children'] ?? [], [...$path, $node['id'] ?? null]);
        }
    };
    $find($items, []);
@endphp

{{-- A tree of nested items, for the category tree (design-system.md §8): one item is in the tab order, the arrows walk and open it, three levels at most. It follows the WAI-ARIA tree pattern; a link inside an item is followed with Enter. A long name wraps. --}}
<ul role="tree" aria-label="{{ $label }}" x-data="storeTree" x-on:click="click" x-on:keydown="keydown" {{ $attributes->class('flex min-w-0 flex-col border-y border-border') }} data-tree-view>
    @include('partials.tree-branch', ['nodes' => $items, 'level' => 1, 'selected' => $selected, 'focus' => $selected ?? ($items[0]['id'] ?? null), 'ancestors' => $ancestors])
</ul>
