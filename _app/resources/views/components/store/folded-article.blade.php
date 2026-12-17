@props(['name', 'title', 'minutes', 'anchors' => [], 'levels' => ['h3']])

@php
    $rule = 'bg-text-strong/50';
    $contents = count($anchors) >= 2;
    $attributesOfToc = new \Illuminate\View\ComponentAttributeBag(['data-'.$name.'-toc' => true]);
    $attributesOfToggle = new \Illuminate\View\ComponentAttributeBag(['data-'.$name.'-toggle' => true]);
@endphp
{{-- The folded article (spec 087 design.md "Teknik Föy", spec 096 §5): a heading with the reading time, the contents list beside the reading column, and a body that folds to its first lines under a fade once the script runs; "Read more" opens it in place. The whole text is in the page the server sends, so a search engine reads every word. `name` names the section's ids and its data markers. --}}
<section {{ $attributes }} aria-labelledby="{{ $name }}-title" x-data="foldedArticle" x-on:click="reveal($event)" x-on:resize.window.debounce.150ms="measure" data-folded-article data-{{ $name }}>
    <div class="flex min-w-0 flex-col gap-title-desc border-b border-border pb-group lg:flex-row lg:items-center lg:justify-between lg:gap-x-section">
        <div class="flex min-w-0 items-center gap-3">
            <span aria-hidden="true" class="hidden h-8 w-3 shrink-0 flex-col items-center lg:flex"><span class="h-px w-3 {{ $rule }}"></span><span class="w-px flex-1 {{ $rule }}"></span><span class="h-px w-3 {{ $rule }}"></span></span>
            <h2 id="{{ $name }}-title" class="type-display min-w-0 text-balance break-words">{{ $title }}</h2>
        </div>
        <p class="type-caption flex shrink-0 items-center gap-1.5"><x-store.icon name="clock" size="sm" />{{ __('store.blog.minutes', ['count' => $minutes]) }}</p>
    </div>
    <div @class(['mt-group min-w-0', 'lg:grid lg:grid-cols-[minmax(0,15rem)_minmax(0,1fr)] lg:gap-x-section' => $contents])>
        @if ($contents)
            <x-store.toc target="#{{ $name }}-body" :levels="$levels" :headings="$anchors" class="mb-group self-start lg:mb-0" {{ $attributesOfToc }} />
        @endif
        <div class="flex min-w-0 flex-col items-start gap-group">
            <div id="{{ $name }}-body" class="w-full min-w-0" x-ref="body" data-fold-body>
                {{ $slot }}
            </div>
            <x-store.button variant="secondary" class="w-full justify-between gap-3 sm:w-auto sm:min-w-56" x-cloak x-show="folds" aria-controls="{{ $name }}-body" x-bind:aria-expanded="open" x-on:click="toggle" {{ $attributesOfToggle }}>
                <span x-text="open ? {{ \Illuminate\Support\Js::from(__('store.read_less')) }} : {{ \Illuminate\Support\Js::from(__('store.read_more')) }}">{{ __('store.read_more') }}</span>
                <x-store.icon name="chevron-down" size="sm" class="transition-transform duration-(--duration-base) motion-reduce:transition-none" x-bind:class="open && 'rotate-180'" />
            </x-store.button>
        </div>
    </div>
</section>
