@props(['title', 'description' => null, 'breadcrumbs' => null, 'schema' => true, 'level' => 1, 'clamp' => true])

@php
    // One header for every page (PH-13): the title, the description and the path. A page that wants no path passes an empty list;
    // one that passes none gets the home page and itself. Only the order pages keep a long description whole (clamp false, PH-06).
    $descriptionId = 'page-description';
    $headingTag = 'h'.min(6, max(1, (int) $level));
    $crumbSchema = $schema && $breadcrumbs !== null && $breadcrumbs !== [];
    $breadcrumbs ??= [['label' => app(\App\Settings\GeneralSettings::class)->brand_name, 'url' => app(\App\Services\Routing\ContentUrl::class)->home()], ['label' => $title]];
@endphp

<header data-page-header data-page-title="{{ $title }}" {{ $attributes->class(['relative border-b border-border blueprint bg-position-[0_-1px] overflow-x-clip']) }}>
    <x-store.corner-marks />
    <div class="container-page relative flex flex-col gap-title-desc py-page-header">
        <{{ $headingTag }} class="type-page-title max-w-full break-words">{{ $title }}</{{ $headingTag }}>
        @if ($description !== null && ! $clamp)
            <p id="{{ $descriptionId }}" class="type-description max-w-prose">{{ $description }}</p>
        @elseif ($description !== null)
            {{-- The clamp is applied by Alpine only, when at least two lines would be hidden, so the whole text stays readable without JavaScript (PH-06). It opens under a mouse, on a tap and on Enter or Space; no button. --}}
            <div x-data="clampText" data-typewriter x-on:resize.window.debounce.150ms="measure()" class="max-w-prose min-w-0">
                <p id="{{ $descriptionId }}" x-ref="text" x-bind:class="{ 'line-clamp-2': overflowing && ! expanded, 'cursor-pointer': overflowing }" x-bind:tabindex="overflowing ? 0 : null" x-on:pointerenter="hover($event)" x-on:pointerleave="leave($event)" x-on:click="press($event)" x-on:keydown.enter.prevent="toggle()" x-on:keydown.space.prevent="toggle()" class="type-description">{{ $description }}</p>
            </div>
        @endif
        @isset($aside)
            {{-- One short line beside the title on a wide screen (checkout: "already have an account?"); under the description on a phone. --}}
            <div class="min-w-0 lg:absolute lg:inset-e-gutter lg:top-1/2 lg:-translate-y-1/2" data-page-header-aside>{{ $aside }}</div>
        @endisset
        @if ($breadcrumbs !== [])
            {{-- The links keep their touch height; the half of it the text does not fill is taken off the bottom so the block sits centred in the header. --}}
            <x-store.breadcrumb :items="$breadcrumbs" :schema="$crumbSchema" class="type-caption [--spacing-tap:calc(1lh+10px)] -mt-[3px] mb-[calc((1lh-var(--spacing-tap))/2)]" />
        @endif
    </div>
</header>
