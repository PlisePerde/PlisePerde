@php
    $rule = 'bg-text-strong/50';
    $heading = $block['title'] ?? __('store.blog.heading');
    $clock = app(\App\Services\Localization\ShopClock::class);
    $posts = array_values($block['posts']);
@endphp
{{-- "Okuma Rafı" (spec 093 design.md): the newest blog posts on the grey band of the gallery, under its dimensioned heading. A shelf of white cards that scrolls sideways and lets the next card show at its edge; each card is one link: the cover with its category, the headline, the excerpt and the reading time beside an arrow. The arrows, the position marks and the way to the blog are the gallery strip's (storeRail). --}}
<section class="full-bleed mt-section min-w-0 border-y border-border bg-surface-muted py-section" aria-labelledby="home-blog-title" data-home-blog>
    <div class="container-page flex min-w-0 flex-col gap-group" x-data="storeRail" x-on:resize.window.debounce.150ms="measure">
        <div class="flex min-w-0 flex-col gap-title-desc lg:flex-row lg:items-center lg:justify-between lg:gap-x-section">
            <div class="flex min-w-0 items-center gap-3">
                <span aria-hidden="true" class="hidden h-8 w-3 shrink-0 flex-col items-center lg:flex"><span class="h-px w-3 {{ $rule }}"></span><span class="w-px flex-1 {{ $rule }}"></span><span class="h-px w-3 {{ $rule }}"></span></span>
                <h2 id="home-blog-title" class="type-display min-w-0 text-balance break-words">{{ $heading }}</h2>
            </div>
            @if (filled($block['intro']))
                <div class="flex min-w-0 items-stretch gap-3 lg:max-w-xl lg:shrink-0">
                    <p class="type-description min-w-0 max-w-prose text-text-muted lg:text-end">{{ $block['intro'] }}</p>
                    <span aria-hidden="true" class="hidden w-8 shrink-0 flex-col items-center lg:flex"><span class="h-px w-3 {{ $rule }}"></span><span class="w-px flex-1 {{ $rule }}"></span><span class="h-px w-3 {{ $rule }}"></span></span>
                </div>
            @endif
        </div>
        <ul role="list" aria-label="{{ $heading }}" class="grid min-w-0 auto-cols-[85%] grid-flow-col gap-(--spacing-grid-gap) overflow-x-auto overscroll-x-contain snap-x snap-mandatory [scrollbar-width:none] md:auto-cols-[45%] lg:auto-cols-[29%] [&::-webkit-scrollbar]:hidden" x-ref="track" x-on:scroll.passive="scrolled">
            @foreach ($posts as $post)
                <li class="flex min-w-0 snap-start" data-rail-tile>
                    <x-store.link :href="$post['url']" class="group/post relative flex w-full min-w-0 flex-col bg-surface outline-none" data-home-blog-post>
                        <div class="relative aspect-[3/2] overflow-hidden bg-surface-sunken" data-home-blog-cover>
                            @if ($post['image'] !== null)
                                <img src="{{ $post['image']->thumb }}" srcset="{{ $post['image']->srcset }}" sizes="(min-width: 1024px) 29vw, (min-width: 768px) 45vw, 85vw" alt="{{ $post['image']->alt }}" width="{{ $post['image']->width }}" height="{{ $post['image']->height }}" loading="lazy" decoding="async" class="size-full object-cover">
                            @endif
                            @if (filled($post['category']))
                                <span class="type-eyebrow absolute start-3 top-3 max-w-[calc(100%-1.5rem)] truncate bg-surface-inverse px-2 py-1 text-text-inverse">{{ $post['category'] }}</span>
                            @endif
                        </div>
                        <div class="flex min-w-0 flex-1 flex-col gap-title-desc p-card lg:p-panel">
                            <h3 class="type-section-title line-clamp-2 break-words underline decoration-transparent underline-offset-4 transition-colors duration-150 group-hover/post:decoration-text-strong">{{ $post['title'] }}</h3>
                            @if (filled($post['excerpt']))
                                <p class="type-description line-clamp-3 text-text-muted">{{ $post['excerpt'] }}</p>
                            @endif
                            <span class="mt-auto flex min-w-0 pt-group"><span class="flex min-w-0 flex-1 items-center justify-between gap-3 border-t border-border-subtle pt-stack">
                                <span class="type-caption min-w-0">{{ implode(' · ', array_filter([$post['minutes'] === null ? null : __('store.blog.minutes', ['count' => $post['minutes']]), $post['date'] === null ? null : $clock->displayDate($post['date'])])) }}</span>
                                <span aria-hidden="true" class="grid size-8 shrink-0 place-items-center border border-border-strong transition-colors duration-150 group-hover/post:bg-surface-inverse group-hover/post:text-text-inverse"><x-store.icon name="arrow-right" size="sm" class="rtl:rotate-180" /></span>
                            </span></span>
                        </div>
                        {{-- The focus ring is drawn over the whole card, cover included, which would paint over a ring on the link itself. --}}
                        <span aria-hidden="true" class="pointer-events-none absolute inset-0 hidden group-focus-visible/post:block focus-ring-inset"></span>
                    </x-store.link>
                </li>
            @endforeach
        </ul>
        <div class="flex min-w-0 flex-col gap-stack md:flex-row md:items-center md:justify-between md:gap-group">
            {{-- Arrows and position marks only while the shelf is wider than its box; without the script it still scrolls by hand. --}}
            <div class="flex min-w-0 items-center gap-3" x-show="scrollable" x-cloak data-rail-controls>
                <x-store.icon-button variant="outline" :label="__('media.previous_slide')" class="max-md:hidden" x-on:click="previous" x-bind:disabled="atStart"><x-store.icon name="chevron-left" class="rtl:rotate-180" /></x-store.icon-button>
                <x-store.icon-button variant="outline" :label="__('media.next_slide')" class="max-md:hidden" x-on:click="next" x-bind:disabled="atEnd"><x-store.icon name="chevron-right" class="rtl:rotate-180" /></x-store.icon-button>
                <span aria-hidden="true" class="flex min-w-0 flex-1 items-center gap-1 md:w-40 md:flex-none">
                    @foreach ($posts as $column => $post)
                        <span class="h-0.5 min-w-2 flex-1 bg-border-strong transition-colors duration-(--duration-base) data-[current=true]:bg-text-strong" x-show="{{ $column }} < stops" x-bind:data-current="stopFor({{ $column }})"></span>
                    @endforeach
                </span>
            </div>
            <x-store.link :href="$block['all']" class="tap store-button store-button-primary store-button-lg min-h-control-lg w-full justify-between text-sm md:ms-auto md:w-auto md:min-w-72" data-home-cta="blog-all">{{ __('blog.all_posts') }}<x-store.icon name="arrow-right" size="sm" /></x-store.link>
        </div>
    </div>
</section>
