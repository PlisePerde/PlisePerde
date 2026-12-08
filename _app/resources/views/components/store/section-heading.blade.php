@props(['number' => null, 'eyebrow' => null, 'title', 'link' => null, 'linkLabel' => null, 'level' => 2, 'description' => null, 'id' => null, 'centered' => false])

@php
    $over = collect([$number, $eyebrow])->filter()->implode(' / ');
@endphp

{{-- The heading above a block of a page (centered: a ruled eyebrow, the heading and the description on the middle axis): x-store.title-block in its section role, with the way to the whole list beside it. --}}
@if ($centered)
    {{-- Entering the screen opens the two rules from the middle outwards and lets the heading and the text rise into place, once; without a script, or with reduced motion, everything simply stands there. --}}
    <div {{ $attributes->class('flex min-w-0 flex-col items-center gap-title-desc pb-group text-center') }} data-title-block="section" data-title-centered x-data="{ shown: false }" x-intersect.once="shown = true">
        @if ($over !== '')
            <p class="type-eyebrow flex w-full max-w-md items-center gap-4"><span aria-hidden="true" class="h-px flex-1 origin-right bg-border-strong motion-safe:transition-transform motion-safe:duration-700" x-bind:class="shown ? 'scale-x-100' : 'motion-safe:scale-x-0'"></span>{{ $over }}<span aria-hidden="true" class="h-px flex-1 origin-left bg-border-strong motion-safe:transition-transform motion-safe:duration-700" x-bind:class="shown ? 'scale-x-100' : 'motion-safe:scale-x-0'"></span></p>
        @endif
        <div class="flex min-w-0 max-w-full flex-col items-center gap-title-desc motion-safe:transition motion-safe:delay-200 motion-safe:duration-700" x-bind:class="shown ? 'translate-y-0 opacity-100' : 'motion-safe:translate-y-3 motion-safe:opacity-0'">
            <h{{ $level }} @if ($id !== null) id="{{ $id }}" @endif class="type-section-title max-w-full break-words">{{ $title }}</h{{ $level }}>
            @if (filled($description))
                <p class="type-description max-w-prose">{{ $description }}</p>
            @endif
        </div>
    </div>
@else
<x-store.title-block :title="$title" :level="$level" :eyebrow="$over === '' ? null : $over" :description="$description" :id="$id" {{ $attributes->class('pb-group') }}>
    @if ($link !== null)
        <x-slot:actions>
            <x-store.link :href="$link" class="tap type-label inline-flex min-w-0 items-center gap-1 text-action-primary hover:text-action-primary-hover">
                {{ $linkLabel }}
                <x-store.icon name="arrow-right" size="sm" />
            </x-store.link>
        </x-slot:actions>
    @endif
</x-store.title-block>
@endif
