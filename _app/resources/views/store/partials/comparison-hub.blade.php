@php
    $cardsId = \App\Services\Content\HeadingAnchors::slug(__('store.comparisons.heading'));
    $faqId = \App\Services\Content\HeadingAnchors::slug(__('seo.faq'));
    // The contents list is part of the page the server sends: the heading rows come from the same blocks that draw the headings, so a crawler and a reader without scripts get the same list.
    $rows = [
        ...\App\Services\Content\HeadingAnchors::of($introBlocks),
        ['id' => $cardsId, 'label' => __('store.comparisons.heading'), 'level' => 2],
        ...\App\Services\Content\HeadingAnchors::of($blocks),
        ...($faq === [] ? [] : [['id' => $faqId, 'label' => __('seo.faq'), 'level' => 2]]),
    ];
@endphp

{{-- The comparison hub: the contents list sits in a column on the right of the page (under the text on a phone), and follows the reader on a wide screen. --}}
<div class="container-page section-space-bottom min-w-0" data-comparison-hub>
    <div class="grid min-w-0 gap-section lg:grid-cols-[minmax(0,1fr)_16rem]">
        <aside class="min-w-0 lg:col-start-2 lg:row-start-1" data-comparison-toc>
            <div class="lg:sticky lg:top-6">
                <x-store.toc target="#comparison-main" :headings="count($rows) >= 2 ? $rows : []" />
            </div>
        </aside>

        <div id="comparison-main" class="flex min-w-0 flex-col gap-section">
            @if ($introBlocks !== [])
                <section class="min-w-0" data-comparison-intro>
                    <x-store.content-blocks :blocks="$introBlocks" anchored />
                </section>
            @endif

            <section aria-labelledby="{{ $cardsId }}" data-comparison-cards>
                <div class="flex min-w-0 flex-col gap-group">
                    <x-store.title-block :title="__('store.comparisons.heading')" :level="2" id="{{ $cardsId }}" />
                    <x-store.card-group :columns="3">
                        @foreach ($comparisons as $comparison)
                            <x-store.solution-card :title="$comparison['title']" :summary="$comparison['summary']" :href="$comparison['path']" :link-label="__('store.comparisons.open')" :image="$comparison['image']" :alt="$comparison['alt']" />
                        @endforeach
                    </x-store.card-group>
                </div>
            </section>

            <article class="min-w-0">
                <div class="flex min-w-0 flex-col gap-stack">
                    <x-store.content-blocks :blocks="$blocks" anchored />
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
