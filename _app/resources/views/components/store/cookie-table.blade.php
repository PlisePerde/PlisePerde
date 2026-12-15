@props(['title', 'folded' => false])

@if ($folded)
    <details {{ $attributes->class('group min-w-0 border-t border-border') }} data-cookie-table>
        <summary class="tap disclosure-summary flex min-h-11 cursor-pointer items-center justify-between gap-stack py-2 hover:bg-surface-muted">
            <span class="type-item-title min-w-0 break-words">{{ $title }}</span>
            <x-store.icon name="chevron-down" size="sm" class="shrink-0 group-open:rotate-180" />
        </summary>
        <div class="min-w-0 pb-card-compact">{{ $slot }}</div>
    </details>
@else
    <section {{ $attributes->class('mt-stack min-w-0') }}>
        <h2 class="type-section-title">{{ $title }}</h2>
        {{ $slot }}
    </section>
@endif
