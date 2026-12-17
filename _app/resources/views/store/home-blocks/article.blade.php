@php
    $rule = 'bg-text-strong/50';
    $contents = count($block['anchors']) >= 2;
@endphp
{{-- "Teknik Föy" (spec 087 design.md): the article at the foot of the home page. The whole text is in the page the server sends; once the script runs, the reading column folds to its first lines under a fade and "Read more" opens it in place, so a search engine reads every word and a visitor is not handed a wall of text. The contents list beside it opens the article at the heading it names. --}}
<section class="section-space-top min-w-0" aria-labelledby="home-article-title" x-data="foldedArticle" x-on:click="reveal($event)" x-on:resize.window.debounce.150ms="measure" data-folded-article data-home-article>
    <div class="flex min-w-0 flex-col gap-title-desc border-b border-border pb-group lg:flex-row lg:items-center lg:justify-between lg:gap-x-section">
        <div class="flex min-w-0 items-center gap-3">
            <span aria-hidden="true" class="hidden h-8 w-3 shrink-0 flex-col items-center lg:flex"><span class="h-px w-3 {{ $rule }}"></span><span class="w-px flex-1 {{ $rule }}"></span><span class="h-px w-3 {{ $rule }}"></span></span>
            <h2 id="home-article-title" class="type-display min-w-0 text-balance break-words">{{ $block['title'] }}</h2>
        </div>
        <p class="type-caption flex shrink-0 items-center gap-1.5"><x-store.icon name="clock" size="sm" />{{ __('store.blog.minutes', ['count' => $block['minutes']]) }}</p>
    </div>
    <div @class(['mt-group min-w-0', 'lg:grid lg:grid-cols-[minmax(0,15rem)_minmax(0,1fr)] lg:gap-x-section' => $contents])>
        @if ($contents)
            <x-store.toc target="#home-article-body" :levels="['h3', 'h4']" :headings="$block['anchors']" class="mb-group self-start lg:mb-0" data-home-article-toc />
        @endif
        <div class="flex min-w-0 flex-col items-start gap-group">
            <div id="home-article-body" class="w-full min-w-0" x-ref="body" data-fold-body>
                <x-store.content-blocks :blocks="$block['blocks']" :anchored="true" :level="2" :base="3" />
            </div>
            <x-store.button variant="secondary" class="w-full justify-between gap-3 sm:w-auto sm:min-w-56" x-cloak x-show="folds" aria-controls="home-article-body" x-bind:aria-expanded="open" x-on:click="toggle" data-home-article-toggle>
                <span x-text="open ? {{ \Illuminate\Support\Js::from(__('store.read_less')) }} : {{ \Illuminate\Support\Js::from(__('store.read_more')) }}">{{ __('store.read_more') }}</span>
                <x-store.icon name="chevron-down" size="sm" class="transition-transform duration-(--duration-base) motion-reduce:transition-none" x-bind:class="open && 'rotate-180'" />
            </x-store.button>
        </div>
    </div>
</section>
