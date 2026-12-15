@props(['name', 'url', 'number' => null, 'image' => null, 'overlay' => false, 'description' => null, 'sizes' => '(min-width: 1024px) 17vw, (min-width: 768px) 33vw, 50vw', 'fullName' => null, 'arrow' => true])

{{-- The overlay look: a tall picture with the name on a dark band at its foot; the picture grows slowly under the pointer. --}}
@if ($overlay)
    <x-store.link :href="$url" {{ $attributes->class('tap group relative flex aspect-4/5 min-w-0 flex-col justify-end') }}>
        <span class="absolute inset-0 overflow-hidden">
            @if ($image !== null)
                <x-store.responsive-image :image="$image" :alt="$image->alt" aria-hidden="true" :sizes="$sizes" loading="lazy" class="absolute inset-0 size-full object-cover motion-safe:transition-transform motion-safe:duration-700 motion-safe:group-hover:scale-105" />
            @endif
            {{-- A faint veil that deepens under the pointer, so the tile in use reads as the chosen one. --}}
            <span aria-hidden="true" class="pointer-events-none absolute inset-0 bg-surface-inverse/0 motion-safe:transition-colors motion-safe:duration-300 group-hover:bg-surface-inverse/15 group-focus-within:bg-surface-inverse/15"></span>
        </span>
        {{-- The band is in the flow, so a long word or a large text size makes the tile taller instead of being cut off. The arrow (left out where the row around it already says "this opens") floats at the foot corner; the name keeps clear of it on one line, and a name longer than the tile ends in an ellipsis instead of breaking. --}}
        <span class="relative flex items-end bg-linear-to-t from-surface-inverse/85 to-transparent px-card pt-16 pb-card">
                <span @class(['flex min-w-0 flex-1 flex-col', 'pe-6' => $arrow])>
                    <span class="type-card-title text-text-inverse"><span class="block truncate">{{ $name }}</span>@if (filled($fullName) && $fullName !== $name)<span class="sr-only">, {{ $fullName }}</span>@endif</span>
                    @if ($description !== null)
                        {{-- Where a pointer exists the text is folded away and slides up under the name on hover or focus, pushing the name up; touch screens always show it. --}}
                        <span class="grid grid-rows-[1fr] [@media(hover:hover)]:grid-rows-[0fr] [@media(hover:hover)]:group-hover:grid-rows-[1fr] [@media(hover:hover)]:group-focus-within:grid-rows-[1fr] motion-safe:transition-[grid-template-rows] motion-safe:duration-300">
                            <span class="min-h-0 overflow-hidden">
                                <span class="type-caption line-clamp-3 pt-title-desc-tight text-text-inverse/85 [@media(hover:hover)]:translate-y-2 [@media(hover:hover)]:opacity-0 [@media(hover:hover)]:group-hover:translate-y-0 [@media(hover:hover)]:group-hover:opacity-100 [@media(hover:hover)]:group-focus-within:translate-y-0 [@media(hover:hover)]:group-focus-within:opacity-100 motion-safe:transition motion-safe:duration-300">{{ $description }}</span>
                            </span>
                        </span>
                    @endif
                </span>
                @if ($arrow)
                    <span class="pointer-events-none absolute inset-e-card bottom-card flex h-5 items-center">
                        <x-store.icon name="arrow-right" size="sm" class="text-text-inverse motion-safe:transition-transform motion-safe:group-hover:translate-x-1" />
                    </span>
                @endif
        </span>
        {{-- The corner marks (DS-06) show only while the pointer or the keyboard is on the tile; inside it, so the tile has no overflow. --}}
        <x-store.corner-marks class="[&_.corner-mark]:m-1.5 [&_.corner-mark]:border-text-inverse opacity-0 motion-safe:transition-opacity motion-safe:duration-300 group-hover:opacity-100 group-focus-within:opacity-100" />
    </x-store.link>
@else

<x-store.link :href="$url" {{ $attributes->class('group relative block min-w-0') }}>
    <span class="blueprint-lg block aspect-square overflow-hidden">
        @if ($image !== null)
            <x-store.responsive-image :image="$image" :alt="$image->alt" aria-hidden="true" sizes="(min-width: 1024px) 17vw, (min-width: 768px) 33vw, 50vw" loading="lazy" class="size-full object-cover" />
        @endif
    </span>
    <span class="flex min-w-0 items-center justify-between gap-2 py-card-compact">
        <span class="flex min-w-0 flex-col gap-title-desc-tight">
            @if ($number !== null)
                <span class="type-eyebrow">{{ $number }}</span>
            @endif
            <span class="type-card-title break-words">{{ $name }}</span>
        </span>
        <x-store.icon name="arrow-right" size="sm" class="text-text-muted group-hover:text-action-primary" />
    </span>
</x-store.link>
@endif
