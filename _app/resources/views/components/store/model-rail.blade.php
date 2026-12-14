@props(['id', 'title', 'intro' => null, 'items', 'allUrl' => null, 'allLabel' => null])

@php
    $count = count($items);
    $pad = max(2, strlen((string) $count));
    $number = static fn (int $position): string => str_pad((string) $position, $pad, '0', STR_PAD_LEFT);
    $rule = 'bg-text-strong/50';
    $live = 'transition-colors duration-200 group-hover/tile:bg-action-primary group-focus-within/tile:bg-action-primary';
@endphp

{{-- The model row of the home page drawn as a dimensioned drawing: a ruled dimension line over each tile, height lines at both ends of the heading and beside the row. On a phone the row is a swipeable strip with a position counter; above it a grid. --}}
<section {{ $attributes->class('min-w-0') }} aria-labelledby="{{ $id }}" x-data="storeRail" x-on:resize.window.debounce.150ms="measure" data-model-rail>
    <div class="flex min-w-0 flex-col gap-title-desc pb-group lg:flex-row lg:items-center lg:justify-between lg:gap-x-section">
        <div class="flex min-w-0 items-center gap-3">
            <span aria-hidden="true" class="hidden h-8 w-3 shrink-0 flex-col items-center lg:flex"><span class="h-px w-3 {{ $rule }}"></span><span class="w-px flex-1 {{ $rule }}"></span><span class="h-px w-3 {{ $rule }}"></span></span>
            <h2 id="{{ $id }}" class="type-display min-w-0 text-balance break-words">{{ $title }}</h2>
        </div>
        @if (filled($intro))
            <div class="flex min-w-0 items-stretch gap-3 lg:max-w-xl lg:shrink-0">
                <p class="type-description min-w-0 max-w-prose text-text-muted lg:text-end">{{ $intro }}</p>
                <span aria-hidden="true" class="hidden w-8 shrink-0 flex-col items-center lg:flex"><span class="h-px w-3 {{ $rule }}"></span><span class="w-px flex-1 {{ $rule }}"></span><span class="h-px w-3 {{ $rule }}"></span></span>
            </div>
        @endif
    </div>

    <div class="flex min-w-0 gap-3">
        <ul role="list" aria-labelledby="{{ $id }}" class="flex min-w-0 flex-1 snap-x snap-mandatory gap-(--spacing-grid-gap) overflow-x-auto overscroll-x-contain [scrollbar-width:none] md:grid md:grid-cols-3 md:overflow-visible xl:grid-cols-6 [&::-webkit-scrollbar]:hidden" x-ref="track" x-on:scroll.passive="scrolled">
            @foreach ($items as $item)
                <li class="group/tile flex w-[62%] shrink-0 snap-start flex-col gap-2 md:w-auto" data-rail-tile>
                    <span aria-hidden="true" class="flex h-3 items-center gap-2 border-x border-text-strong/50 transition-colors duration-200 group-hover/tile:border-action-primary group-focus-within/tile:border-action-primary">
                        <span class="h-px flex-1 {{ $rule }} {{ $live }}"></span>
                        <span class="type-eyebrow leading-none tabular-nums">{{ $number($loop->iteration) }}</span>
                        <span class="h-px flex-1 {{ $rule }} {{ $live }}"></span>
                    </span>
                    <x-store.category-card :name="$item['tile_title'] ?? $item['name']" :full-name="$item['name']" :url="$item['url']" :image="$item['picture'] ?? null" :overlay="true" sizes="(min-width: 1280px) 16vw, (min-width: 768px) 31vw, 62vw" />
                </li>
            @endforeach
        </ul>
        @if ($allUrl !== null)
            {{-- The height line beside the row carries the way to the whole range, written along it like a dimension figure. A pseudo-element widens the 32px column to a 44px touch target. --}}
            <x-store.link :href="$allUrl" class="group/all relative mt-5 flex w-8 shrink-0 flex-col items-center text-text-strong before:absolute before:inset-y-0 before:-inset-x-1.5 before:content-['']" data-home-cta="models-all">
                <span aria-hidden="true" class="h-px w-3 {{ $rule }} transition-colors duration-200 group-hover/all:bg-action-primary group-focus-visible/all:bg-action-primary"></span>
                <span aria-hidden="true" class="w-px flex-1 {{ $rule }} transition-colors duration-200 group-hover/all:bg-action-primary group-focus-visible/all:bg-action-primary"></span>
                <span class="type-label whitespace-nowrap py-3 [writing-mode:vertical-rl]">{{ $allLabel }}</span>
                <x-store.icon name="arrow-right" size="sm" class="mb-3 text-action-primary motion-safe:transition-transform motion-safe:duration-150 motion-safe:group-hover/all:translate-x-0.5" />
                <span aria-hidden="true" class="w-px flex-1 {{ $rule }} transition-colors duration-200 group-hover/all:bg-action-primary group-focus-visible/all:bg-action-primary"></span>
                <span aria-hidden="true" class="h-px w-3 {{ $rule }} transition-colors duration-200 group-hover/all:bg-action-primary group-focus-visible/all:bg-action-primary"></span>
            </x-store.link>
        @endif
    </div>

    @if ($count > 1)
        {{-- Phone only, and only once the script runs: without it the strip still swipes and every tile stays a plain link. --}}
        <div role="group" aria-label="{{ __('store.home.models_nav') }}" class="mt-stack flex items-center gap-3 md:hidden" x-cloak data-rail-controls>
            <p aria-hidden="true" class="type-eyebrow w-14 shrink-0 tabular-nums"><span x-text="counter">{{ $number(1) }}</span> / {{ $number($count) }}</p>
            <ul role="list" class="flex min-w-0 flex-1 gap-1">
                @foreach ($items as $item)
                    <li class="flex-1">
                        <button type="button" class="group/seg flex h-11 w-full items-center" aria-label="{{ $item['name'] }}" @if ($loop->first) aria-current="true" @endif x-bind:aria-current="markFor({{ $loop->index }})" x-on:click="go({{ $loop->index }})">
                            <span class="block h-0.5 w-full bg-border-strong transition-colors duration-200 group-aria-[current=true]/seg:bg-text-strong"></span>
                        </button>
                    </li>
                @endforeach
            </ul>
            <div class="flex shrink-0">
                @foreach (['previous' => 'chevron-left', 'next' => 'chevron-right'] as $step => $icon)
                    <button type="button" class="tap group/arrow grid size-11 place-items-center" aria-label="{{ __('store.home.models_'.$step) }}" x-on:click="{{ $step }}" x-bind:disabled="{{ $step === 'previous' ? 'atStart' : 'atEnd' }}" @if ($step === 'previous') disabled @endif>
                        <span class="grid size-8 place-items-center border border-border-strong transition-colors duration-150 group-enabled/arrow:group-hover/arrow:bg-surface-inverse group-enabled/arrow:group-hover/arrow:text-text-inverse group-disabled/arrow:opacity-35"><x-store.icon :name="$icon" size="sm" class="rtl:rotate-180" /></span>
                    </button>
                @endforeach
            </div>
        </div>
    @endif
</section>
