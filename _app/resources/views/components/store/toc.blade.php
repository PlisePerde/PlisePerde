@props(['target', 'levels' => ['h2', 'h3'], 'title' => null, 'minimum' => 2, 'headings' => [], 'sticky' => true, 'ruled' => false])

@php
    $title ??= __('layout.toc.title');
    $selectors = array_values(array_intersect(array_map('strval', $levels), ['h2', 'h3', 'h4']));
    $indents = [2 => 'ps-4', 3 => 'ps-8', 4 => 'ps-12'];
    $linkClasses = 'toc-link tap flex min-w-0 items-center wrap-anywhere text-sm text-text-muted hover:text-text-strong';
@endphp

{{-- A table of contents for a long article, named by a CSS selector in "target". Two ways to fill it: pass "headings" ([id, label, level] rows) and the list is part of the page, readable without JavaScript; or leave it out and the browser builds the list from the headings of the target, cloning the row templates below (scripts never write markup of their own). The list is sticky from the large breakpoint and folds under its title on a phone; the heading in view carries aria-current="location". Without headings and without JavaScript it stays hidden, because an empty list would be a shell. --}}
<nav x-data="storeToc" data-target="{{ $target }}" data-levels="{{ implode(',', $selectors) }}" data-minimum="{{ (int) $minimum }}" @if ($headings === []) hidden @endif aria-label="{{ __('layout.toc.label') }}" {{ $attributes->class(['toc', 'border-s border-border' => ! $ruled, 'group-rule pb-stack' => $ruled, 'lg:sticky lg:top-24' => $sticky]) }} data-toc>
    <details x-ref="details" class="group/toc" open>
        <summary x-ref="summary" x-on:click="guard($event)" class="tap type-eyebrow flex cursor-pointer disclosure-summary items-center justify-between gap-2 ps-4 lg:cursor-default">
            <span class="min-w-0 wrap-anywhere">{{ $title }}</span>
            <x-store.icon name="chevron-down" size="sm" class="accordion-icon group-open/toc:rotate-180 lg:hidden" />
        </summary>
        <ol role="list" class="flex flex-col pb-2" data-toc-list>
            @forelse ($headings as $heading)
                <li><x-store.link :href="'#'.$heading['id']" :mark="false" class="{{ $linkClasses }} {{ $indents[max(2, min(4, (int) ($heading['level'] ?? 2)))] }}">{{ $heading['label'] }}</x-store.link></li>
            @empty
                <template x-ref="row"><li><x-store.link href="#" :mark="false" class="{{ $linkClasses }}" data-toc-link>{{ $title }}</x-store.link></li></template>
            @endforelse
        </ol>
    </details>
</nav>
