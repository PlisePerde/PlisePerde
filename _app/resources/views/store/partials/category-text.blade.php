@php
    $rule = 'bg-text-strong/50';
    $contents = count($text['anchors']) >= 2;
@endphp
{{-- The category guide (spec 096 design.md §5): the "Teknik Föy" language of the home article. A heading with the reading time, the contents list beside the reading column, and a body that folds to its first lines once the script runs. The whole text is in the page the server sends. --}}
<section class="container-page section-space-bottom min-w-0" aria-labelledby="category-text-title" x-data="foldedArticle" x-on:click="reveal($event)" x-on:resize.window.debounce.150ms="measure" data-folded-article data-category-text>
    <div class="flex min-w-0 flex-col gap-title-desc border-b border-border pb-group lg:flex-row lg:items-center lg:justify-between lg:gap-x-section">
        <div class="flex min-w-0 items-center gap-3">
            <span aria-hidden="true" class="hidden h-8 w-3 shrink-0 flex-col items-center lg:flex"><span class="h-px w-3 {{ $rule }}"></span><span class="w-px flex-1 {{ $rule }}"></span><span class="h-px w-3 {{ $rule }}"></span></span>
            <h2 id="category-text-title" class="type-display min-w-0 text-balance break-words">{{ __('store.category_guide', ['name' => $name]) }}</h2>
        </div>
        <p class="type-caption flex shrink-0 items-center gap-1.5"><x-store.icon name="clock" size="sm" />{{ __('store.blog.minutes', ['count' => $text['minutes']]) }}</p>
    </div>
    <div @class(['mt-group min-w-0', 'lg:grid lg:grid-cols-[minmax(0,15rem)_minmax(0,1fr)] lg:gap-x-section' => $contents])>
        @if ($contents)
            <x-store.toc target="#category-text-body" :levels="['h3']" :headings="$text['anchors']" class="mb-group self-start lg:mb-0" data-category-text-toc />
        @endif
        <div class="flex min-w-0 flex-col items-start gap-group">
            <div id="category-text-body" class="w-full min-w-0" x-ref="body" data-fold-body>
                <x-store.prose class="category-guide">{{ new \Illuminate\Support\HtmlString($text['html']) }}</x-store.prose>
            </div>
            <x-store.button variant="secondary" class="w-full justify-between gap-3 sm:w-auto sm:min-w-56" x-cloak x-show="folds" aria-controls="category-text-body" x-bind:aria-expanded="open" x-on:click="toggle" data-category-text-toggle>
                <span x-text="open ? {{ \Illuminate\Support\Js::from(__('store.read_less')) }} : {{ \Illuminate\Support\Js::from(__('store.read_more')) }}">{{ __('store.read_more') }}</span>
                <x-store.icon name="chevron-down" size="sm" class="transition-transform duration-(--duration-base) motion-reduce:transition-none" x-bind:class="open && 'rotate-180'" />
            </x-store.button>
        </div>
    </div>
</section>
