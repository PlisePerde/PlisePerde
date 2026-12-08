@props(['title', 'text' => null, 'primary' => null, 'secondary' => null, 'variant' => 'default', 'level' => 2, 'id' => null])

@php
    $headingId = $id ?? 'cta-'.substr(md5($title), 0, 8);
    $variants = [
        'default' => 'border border-border bg-surface',
        'muted' => 'border border-border bg-surface-muted',
        'dark' => 'on-inverse border border-border-emphasis bg-surface-inverse',
        'accent' => 'on-inverse border border-action-primary bg-action-primary',
    ];
    $inverse = in_array($variant, ['dark', 'accent'], true);
@endphp

{{-- A band that asks for one next step (design-system.md §8): a heading, one sentence and at most two actions; on the dark and accent looks the second action is the quiet inverse one. --}}
<section aria-labelledby="{{ $headingId }}" {{ $attributes->class(['flex min-w-0 flex-col gap-group p-hero md:flex-row md:items-center md:justify-between', $variants[$variant] ?? $variants['default']]) }} data-cta-band="{{ $variant }}">
    <x-store.title-block class="max-w-prose" :title="$title" :level="$level" :id="$headingId" :description="$text" />
    @if ($primary !== null || $secondary !== null)
        <div class="flex min-w-0 flex-wrap gap-action">
            @if ($primary !== null)
                <x-store.button :href="$primary['href']" :variant="$variant === 'accent' ? 'secondary' : 'primary'">{{ $primary['label'] }}</x-store.button>
            @endif
            @if ($secondary !== null)
                <x-store.button :href="$secondary['href']" :variant="$inverse ? 'ghost-inverse' : 'secondary'">{{ $secondary['label'] }}</x-store.button>
            @endif
        </div>
    @endif
</section>
