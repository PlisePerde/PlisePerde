@php
    $lead = collect($block['needs'])->firstWhere('popular', true) ?? $block['needs'][0];
    $leadPicture = $lead['picks'][0]['picture'] ?? null;
    $mounting = $block['mounting'] ?? null;
@endphp
{{-- The home page's two choices (spec 094, design.md "Beşinci tur"): which blind, and how it is mounted. Each card is a heading with one button; the blind card's button opens the fabric finder in a dialog. The mounting card shows the mounting hub's own summary and a button to it (sixth round). From lg the two cards share three subgrid rows, so their headings, texts and buttons stand on one line. --}}
<div x-data class="section-space-top flex min-w-0 flex-col gap-(--spacing-grid-gap) lg:grid lg:grid-cols-2 lg:grid-rows-[auto_1fr_auto] lg:gap-y-group">
    <section aria-labelledby="home-finder-title" class="relative isolate flex min-w-0 flex-col gap-group overflow-hidden border border-transparent bg-surface-inverse p-panel text-text-inverse lg:row-span-3 lg:grid lg:grid-rows-subgrid">
        @if ($leadPicture !== null)
            <x-store.responsive-image :image="$leadPicture" :alt="$leadPicture->alt" aria-hidden="true" sizes="(min-width: 1024px) 35vw, 100vw" loading="lazy" class="choice-visual opacity-50" />
        @endif
        <div class="flex min-w-0 flex-col gap-eyebrow-title lg:row-start-1">
            <p aria-hidden="true" class="type-data flex items-center gap-3 tabular-nums text-action-primary">01<span class="h-px flex-1 bg-text-inverse/25"></span></p>
            <h2 id="home-finder-title" class="type-display max-w-full break-words text-text-inverse">{{ $block['title'] ?? __('store.home.finder_title') }}</h2>
        </div>
        @if ($block['intro'] !== null)
            <p class="type-description max-w-prose text-text-inverse/80 lg:row-start-2">{{ $block['intro'] }}</p>
        @endif
        <x-store.button size="lg" aria-haspopup="dialog" data-finder-open x-on:click="$dispatch('open-fabric-finder', { trigger: $el })" class="w-full justify-between self-start sm:w-auto sm:min-w-72 lg:row-start-3 lg:self-end lg:justify-self-start">{{ __('store.home.finder_choose') }}<x-store.icon name="arrow-right" size="sm" /></x-store.button>
        <x-store.corner-marks class="[&_.corner-mark]:m-1.5 [&_.corner-mark]:border-text-inverse opacity-60" />
    </section>
    <section aria-labelledby="home-mounting-title" class="flex min-w-0 flex-col gap-group border border-border-subtle bg-surface p-panel lg:row-span-3 lg:grid lg:grid-rows-subgrid">
        <div class="flex min-w-0 flex-col gap-eyebrow-title lg:row-start-1">
            <p aria-hidden="true" class="type-data flex items-center gap-3 tabular-nums text-text-muted">02<span class="h-px flex-1 bg-border-subtle"></span></p>
            <h2 id="home-mounting-title" class="type-display max-w-full break-words">{{ __('store.home.mounting_title') }}</h2>
        </div>
        @if ($mounting !== null)
            @if ($mounting['summary'] !== null)
                <p class="type-description max-w-prose text-text-muted lg:row-start-2">{{ $mounting['summary'] }}</p>
            @endif
            <x-store.button variant="secondary" size="lg" :href="$mounting['path']" data-mounting-link class="w-full justify-between self-start sm:w-auto sm:min-w-72 lg:row-start-3 lg:self-end lg:justify-self-start">{{ __('store.home.mounting_choose') }}<x-store.icon name="arrow-right" size="sm" /></x-store.button>
        @endif
    </section>
    <x-store.dialog name="fabric-finder" :title="$block['title'] ?? __('store.home.finder_title')" size="wide">
        <x-store.fabric-finder :block="$block" />
    </x-store.dialog>
</div>
