@props(['title', 'description' => null, 'meta' => null, 'href' => null, 'icon' => null])

{{-- The one list row (design-system.md §8.6): icon, title, a second line, a value and, when it opens something, a chevron. Use it inside a <ul>. --}}
<li {{ $attributes->class('border-b border-border') }}>
    @if ($href !== null)
        <x-store.link :href="$href" class="tap flex items-center gap-3 px-1 py-2 hover:bg-surface-muted active:bg-surface-sunken">
            @include('partials.list-row-body')
            <x-store.icon name="chevron-right" size="sm" class="text-text-muted rtl:rotate-180" />
        </x-store.link>
    @else
        <div class="flex min-h-11 items-center gap-3 px-1 py-2">
            @include('partials.list-row-body')
        </div>
    @endif
</li>
