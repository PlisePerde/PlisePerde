@php
    $number = static fn (int $position): string => str_pad((string) $position, 2, '0', STR_PAD_LEFT);
@endphp

{{-- The gallery page's photo groups (spec 095, design.md): an index of the groups, then each group with its number, name, count and mosaic. --}}
@if (count($groups) > 1)
    <nav class="container-page section-space-bottom" aria-label="{{ __('store.corporate.gallery.index') }}" data-gallery-index>
        <ul role="list" class="grid gap-px border border-border-subtle bg-border-subtle lg:grid-cols-3">
            @foreach ($groups as $group)
                <li class="flex min-w-0">
                    <a href="#gallery-{{ $group['key'] }}" class="group/jump tap flex min-h-11 w-full min-w-0 items-center gap-3 bg-surface px-4 py-3 transition-colors duration-(--duration-base) hover:bg-surface-muted focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus">
                        <span aria-hidden="true" class="type-data tabular-nums text-text-muted transition-colors duration-(--duration-base) group-hover/jump:text-action-primary">{{ $number($loop->iteration) }}</span>
                        <span class="type-card-title min-w-0 flex-1 break-words">{{ $group['name'] }}</span>
                        <span class="type-caption shrink-0 tabular-nums text-text-muted">{{ trans_choice('store.corporate.gallery.count', $group['count'], ['count' => $group['count']]) }}</span>
                        <x-store.icon name="arrow-down" size="sm" class="text-text-muted transition-transform duration-(--duration-base) group-hover/jump:translate-y-0.5 motion-reduce:transition-none" />
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
@endif

@foreach ($groups as $group)
    <section id="gallery-{{ $group['key'] }}" class="container-page section-space-bottom min-w-0" aria-labelledby="gallery-{{ $group['key'] }}-title" data-gallery-group="{{ $group['key'] }}">
        <div class="flex min-w-0 flex-col gap-group">
            <div class="flex min-w-0 flex-wrap items-end justify-between gap-x-group gap-y-2 border-b border-border-subtle pb-stack">
                <div class="flex min-w-0 items-baseline gap-3">
                    <span aria-hidden="true" class="type-data tabular-nums text-action-primary">{{ $number($loop->iteration) }}</span>
                    <h2 id="gallery-{{ $group['key'] }}-title" class="type-section-title min-w-0 break-words">{{ $group['name'] }}</h2>
                </div>
                <p class="type-caption tabular-nums text-text-muted">{{ trans_choice('store.corporate.gallery.count', $group['count'], ['count' => $group['count']]) }}</p>
            </div>
            <x-store.photo-mosaic :images="$group['pictures']" :name="$group['name']" :flip="$loop->even" :eager="$loop->first" />
        </div>
    </section>
@endforeach
