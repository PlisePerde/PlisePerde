@props(['items', 'id', 'multiple' => false, 'level' => 3, 'label' => null])

@php
    $headingTag = 'h'.min(6, max(2, (int) $level));
    $normalised = array_values(array_map(static fn (array $item): array => [
        'id' => $id.'-'.$item['id'],
        'title' => (string) $item['title'],
        'body' => $item['body'],
        'open' => (bool) ($item['open'] ?? false),
        'disabled' => (bool) ($item['disabled'] ?? false),
    ], $items));
@endphp

{{-- A generic accordion (WAI-ARIA accordion pattern): each heading holds one button that shows or hides its region. Without JavaScript every region is open and readable; Alpine marks the group ready, closes the regions that start closed, keeps one open unless "multiple", walks the buttons with the arrows and opens the item named by the address hash. The FAQ block keeps its own markup (it carries schema); this one is for any other disclosure list. --}}
<div x-data="storeAccordion(@js((bool) $multiple))" x-on:keydown="keydown" x-on:hashchange.window="fromHash" {{ $attributes->class('flex flex-col border-t border-border') }} data-accordion @if ($label !== null) role="group" aria-label="{{ $label }}" @endif>
    @foreach ($normalised as $item)
        <div id="{{ $item['id'] }}" class="border-b border-border" data-accordion-item @if ($item['open']) data-initial-open @endif>
            <{{ $headingTag }}>
                <button type="button" x-on:click="click" id="{{ $item['id'] }}-trigger" class="tap type-item-title flex w-full items-center justify-between gap-stack px-card-compact py-3 text-start hover:bg-surface-muted aria-disabled:cursor-not-allowed aria-disabled:text-text-muted" aria-expanded="true" aria-controls="{{ $item['id'] }}-panel" @if ($item['disabled']) aria-disabled="true" @endif data-accordion-trigger>
                    <span class="min-w-0 break-words">{{ $item['title'] }}</span>
                    <x-store.icon name="chevron-down" size="sm" class="accordion-icon" />
                </button>
            </{{ $headingTag }}>
            <div id="{{ $item['id'] }}-panel" role="region" aria-labelledby="{{ $item['id'] }}-trigger" class="accordion-panel" data-accordion-panel>
                {{-- The side padding keeps the focus ring of a control in the panel clear of the clipped edge. --}}
                <div class="-mx-1 min-h-0 overflow-hidden px-1">
                    <div class="type-body break-words px-card-compact pb-card">{{ $item['body'] }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>
