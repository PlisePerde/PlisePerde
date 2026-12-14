@php
    $faqId = \App\Services\Content\HeadingAnchors::slug(__('seo.faq'));
    // The contents list is part of the page the server sends: the heading rows come from the same blocks that draw the headings, so a crawler and a reader without scripts get the same list.
    $rows = [
        ...\App\Services\Content\HeadingAnchors::of($blocks),
        ...($faq === [] ? [] : [['id' => $faqId, 'label' => __('seo.faq'), 'level' => 2]]),
    ];
@endphp

{{-- One comparison page: the contents list sits in a column on the right of the page (under the text on a phone), and follows the reader on a wide screen, as on the hub. --}}
<div class="container-page section-space-bottom min-w-0" data-comparison-item>
    <div class="grid min-w-0 gap-section lg:grid-cols-[minmax(0,1fr)_16rem]">
        <aside class="min-w-0 lg:col-start-2 lg:row-start-1" data-comparison-toc>
            <div class="lg:sticky lg:top-6">
                <x-store.toc target="#comparison-main" :headings="count($rows) >= 2 ? $rows : []" />
            </div>
        </aside>

        <div id="comparison-main" class="flex min-w-0 flex-col gap-section">
            <article class="min-w-0">
                <div class="flex min-w-0 flex-col gap-stack">
                    <x-store.content-blocks :blocks="$blocks" anchored />
                    @if ($byline)
                        <p class="type-caption" data-byline>
                            @if ($byline['author'])@if ($byline['authorUrl'])<x-store.link class="underline" rel="author" :href="$byline['authorUrl']">{{ __('store.blog.by', ['author' => $byline['author']]) }}</x-store.link>@else{{ __('store.blog.by', ['author' => $byline['author']]) }}@endif · @endif
                            @if ($byline['published'])<time datetime="{{ $byline['published']->toDateString() }}">{{ app(\App\Services\Localization\ShopClock::class)->displayDate($byline['published']) }}</time>@endif
                            @if ($byline['updated'])@if ($byline['author'] || $byline['published']) · @endif{{ __('store.blog.updated') }} <time datetime="{{ $byline['updated']->toDateString() }}">{{ app(\App\Services\Localization\ShopClock::class)->displayDate($byline['updated']) }}</time>@endif
                        </p>
                    @endif
                </div>
            </article>

            @if ($faq !== [])
                <section aria-labelledby="{{ $faqId }}">
                    <div class="flex min-w-0 flex-col gap-group">
                        <x-store.title-block :title="__('seo.faq')" :level="2" id="{{ $faqId }}" />
                        <x-store.faq :items="$faq" :bare="true" />
                    </div>
                </section>
            @endif
        </div>
    </div>
</div>
