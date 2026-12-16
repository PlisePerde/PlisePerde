@aware(['folded' => false])
@props(['id', 'title' => null, 'heading' => null, 'open' => false])
{{-- heading: the panel's own h2 when it should say more than the short tab label, e.g. the product name, so pages do not share one h2 (SEO-05c). open: a folded panel that starts open besides the description, e.g. the reviews when an old photo filter address arrives. --}}

@if ($folded)
    <details id="panel-{{ $id }}" class="group/panel border-b border-border" @if ($id === 'description' || $open) open @endif {{ $attributes }}>
        <summary class="tap disclosure-summary flex min-h-12 cursor-pointer items-center justify-between gap-action py-title-desc"><h2 class="type-section-title min-w-0 break-words">{{ $title }}</h2><x-store.icon name="chevron-down" size="sm" class="accordion-icon group-open/panel:rotate-180" /></summary>
        <div class="pb-6 pt-2">{{ $slot }}</div>
    </details>
@else

<section role="tabpanel" id="panel-{{ $id }}" aria-labelledby="tab-{{ $id }}" tabindex="0" x-bind:hidden="active !== '{{ $id }}'" {{ $attributes }}>
    @if ($title !== null)
        <h2 class="type-section-title break-words pb-stack">{{ $heading ?? $title }}</h2>
    @endif
    {{ $slot }}
</section>
@endif
